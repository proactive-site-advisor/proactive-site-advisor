<?php

namespace ProactiveSiteAdvisor\Services\Frontend\Traffic;

use ProactiveSiteAdvisor\Abstracts\AbstractRestController;
use ProactiveSiteAdvisor\Models\RateCounter;
use ProactiveSiteAdvisor\Services\Frontend\Traffic\Recorders\NavigationBehaviorRecorder;
use ProactiveSiteAdvisor\Services\Frontend\Traffic\Recorders\NotFoundRecorder;
use ProactiveSiteAdvisor\Services\Frontend\Traffic\Recorders\PageviewRecorder;
use ProactiveSiteAdvisor\Services\Frontend\Traffic\Helpers\ClientIpResolver;
use ProactiveSiteAdvisor\Services\Frontend\Traffic\Helpers\FingerprintGenerator;
use ProactiveSiteAdvisor\Services\Frontend\Traffic\Helpers\HeaderReader;
use ProactiveSiteAdvisor\Utils\DateTimeUtils;
use ProactiveSiteAdvisor\Models\DailyFingerprint;
use WP_REST_Request;
use WP_REST_Server;

if (!defined('ABSPATH')) {
    exit;
}

/**
 * Receives and classifies browser navigation events.
 *
 * @package ProactiveSiteAdvisor\Api\Controllers
 * @since   1.3.0
 */
class NavigationCollectorEndpoint extends AbstractRestController
{
    /** REST endpoint base. */
    protected $rest_base = 'navigation';

    /** Maximum accepted navigation path length. */
    private const MAX_PATH_LENGTH = 512;

    /** Maximum accepted reports per IP and User-Agent per minute. */
    private const RATE_LIMIT = 120;

    /** Rate-limit window in seconds. */
    private const RATE_WINDOW = 60;

    /** Register the navigation collection route. */
    public function registerRoutes(): void
    {
        register_rest_route(
            $this->namespace,
            '/' . $this->rest_base,
            [
                'methods'             => WP_REST_Server::CREATABLE,
                'callback'            => [$this, 'collect'],
                'permission_callback' => '__return_true',
            ]
        );
    }

    /** Validate and process one navigation event. */
    public function collect(WP_REST_Request $request)
    {
        if (!$this->isSameOriginRequest($request)) {
            return $this->error(
                'invalid_origin',
                __('The request origin is not allowed.', 'proactive-site-advisor'),
                403
            );
        }

        $payload = $request->get_json_params();

        if (!is_array($payload)) {
            return $this->error(
                'invalid_payload',
                __('The navigation payload is invalid.', 'proactive-site-advisor')
            );
        }

        $eventId      = isset($payload['event_id']) && is_string($payload['event_id']) ? $payload['event_id'] : '';
        $path         = isset($payload['path']) && is_string($payload['path']) ? $payload['path'] : '';
        $previousPath = isset($payload['previous_path']) && is_string($payload['previous_path']) ? $payload['previous_path'] : '';
        $is404        = isset($payload['is_404']) && is_bool($payload['is_404']) ? $payload['is_404'] : null;

        if (
            $is404 === null ||
            !$this->isValidEventId($eventId) ||
            !$this->isValidPath($path) ||
            ($previousPath !== '' && !$this->isValidPath($previousPath))
        ) {
            return $this->error(
                'invalid_payload',
                __('The navigation payload failed validation.', 'proactive-site-advisor')
            );
        }

        $userAgent = HeaderReader::getUserAgent();
        $clientIp  = ClientIpResolver::getClientIp();

        $hasValidIp = (
            $clientIp !== '' &&
            $clientIp !== 'unknown' &&
            filter_var($clientIp, FILTER_VALIDATE_IP) !== false
        );

        if (
            $hasValidIp &&
            !$this->passesRateLimit($clientIp, $userAgent)
        ) {
            return $this->error(
                'rate_limit_exceeded',
                __('Too many navigation reports were received.', 'proactive-site-advisor'),
                429
            );
        }

        $fingerprint = FingerprintGenerator::generate();

        $correlation = (new BehaviorCorrelator())->record(
            $eventId,
            $previousPath,
            $path,
            $hasValidIp ? $clientIp : '',
            $userAgent
        );

        if (empty($correlation['accepted'])) {
            if (($correlation['reason'] ?? '') === 'duplicate') {
                return $this->success(
                    ['status' => 'duplicate']
                );
            }

            return $this->error(
                'event_processing_failed',
                __('The navigation event could not be processed.', 'proactive-site-advisor'),
                500
            );
        }

        if ($hasValidIp && $userAgent !== '' && $fingerprint !== '') {
            (new NavigationBehaviorRecorder())->recordEvent($fingerprint, $path);
        }

        $classification = $hasValidIp
            ? (new NavigationClassifier())->classify(!empty($correlation['correlated']))
            : NavigationClassifier::UNVERIFIED;

        $today = DateTimeUtils::todayKey();

        if ($classification === NavigationClassifier::HUMAN) {
            if ($is404) {
                if (DailyFingerprint::isBot($fingerprint, $today)) {
                    $classification = NavigationClassifier::UNVERIFIED;
                } else {
                    (new NotFoundRecorder())->record($path);
                }
            } elseif (!(new PageviewRecorder())->recordHuman($fingerprint, $today)) {
                $classification = NavigationClassifier::UNVERIFIED;
            }
        } elseif ($classification === NavigationClassifier::BOT && !$is404) {
            (new PageviewRecorder())->recordBot($fingerprint, $today);
        }

        return $this->success(
            [
                'classification' => $classification,
                'correlated'     => !empty($correlation['correlated']),
            ],
            '',
            202
        );
    }

    /** Verify the browser request origin and Fetch Metadata. */
    private function isSameOriginRequest(WP_REST_Request $request): bool
    {
        $origin = $request->get_header('origin');

        if (!is_string($origin) || $origin === '') {
            return false;
        }

        $originParts = wp_parse_url($origin);
        $homeParts   = wp_parse_url(home_url('/'));

        if (
            !is_array($originParts) ||
            !is_array($homeParts) ||
            empty($originParts['scheme']) ||
            empty($originParts['host']) ||
            empty($homeParts['scheme']) ||
            empty($homeParts['host'])
        ) {
            return false;
        }

        $originValue = strtolower($originParts['scheme'] . '://' . $originParts['host']);
        $homeValue   = strtolower($homeParts['scheme'] . '://' . $homeParts['host']);

        $originPort = isset($originParts['port']) ? (int)$originParts['port'] : null;
        $homePort   = isset($homeParts['port']) ? (int)$homeParts['port'] : null;

        if ($originPort !== $homePort || $originValue !== $homeValue) {
            return false;
        }

        $fetchMode = $request->get_header('sec-fetch-mode');

        return (
            $request->get_header('sec-fetch-site') === 'same-origin' &&
            in_array($fetchMode, ['cors', 'no-cors'], true) &&
            $request->get_header('sec-fetch-dest') === 'empty'
        );
    }

    /** Validate a navigation event UUID. */
    private function isValidEventId(string $eventId): bool
    {
        return (bool)preg_match(
            '/^[a-f0-9]{8}-[a-f0-9]{4}-[a-f0-9]{4}-[a-f0-9]{4}-[a-f0-9]{12}$/i',
            $eventId
        );
    }

    /** Validate a relative navigation path. */
    private function isValidPath(string $path): bool
    {
        if (
            $path === '' ||
            strlen($path) > self::MAX_PATH_LENGTH ||
            strpos($path, '/') !== 0 ||
            strpos($path, '?') !== false ||
            strpos($path, '\\') !== false
        ) {
            return false;
        }

        return !preg_match('/[\x00-\x1F\x7F]/', $path);
    }

    /** Apply an atomic rate limit without storing the raw IP address. */
    private function passesRateLimit(string $ip, string $userAgent): bool
    {
        if (!function_exists('wp_salt')) {
            return false;
        }

        $salt = wp_salt();

        if (!is_string($salt) || $salt === '') {
            return false;
        }

        $hash = substr(
            hash_hmac('sha256', $ip . '|' . $userAgent . '|navigation', $salt),
            0,
            32
        );

        return RateCounter::incrementAndGet($hash, self::RATE_WINDOW) <= self::RATE_LIMIT;
    }
}