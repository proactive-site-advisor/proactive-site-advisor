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

    /** Maximum accepted client User-Agent length. */
    private const MAX_CLIENT_USER_AGENT_LENGTH = 1024;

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

        $clientEnvironment = $this->validateClientEnvironment($payload['client_environment'] ?? null);
        $eventId           = isset($payload['event_id']) && is_string($payload['event_id']) ? $payload['event_id'] : '';
        $path              = isset($payload['path']) && is_string($payload['path']) ? $payload['path'] : '';
        $previousPath      = isset($payload['previous_path']) && is_string($payload['previous_path']) ? $payload['previous_path'] : '';
        $is404             = isset($payload['is_404']) && is_bool($payload['is_404']) ? $payload['is_404'] : null;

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

        $classification = (new NavigationClassifier())->classify(
            !empty($correlation['correlated']),
            $hasValidIp,
            $clientEnvironment
        );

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
        } elseif ($classification === NavigationClassifier::BOT) {
            (new PageviewRecorder())->recordBot(
                $fingerprint,
                $today,
                $clientEnvironment['user_agent'] ?? ''
            );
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

    /**
     * Validate and normalize untrusted client environment evidence.
     *
     * Invalid or missing environment data must not invalidate
     * an otherwise valid navigation event.
     */
    private function validateClientEnvironment($environment): array
    {
        if (!is_array($environment)) {
            return [];
        }

        $validated = [];

        if (
            isset($environment['user_agent']) &&
            is_string($environment['user_agent']) &&
            strlen($environment['user_agent']) <= self::MAX_CLIENT_USER_AGENT_LENGTH &&
            !preg_match('/[\x00-\x1F\x7F]/', $environment['user_agent'])
        ) {
            $validated['user_agent'] = $environment['user_agent'];
        }

        $booleanFields = [
            'screen_valid',
            'viewport_valid',
            'languages_present',
            'automation_detected',
            'webdriver_detected',
        ];

        foreach ($booleanFields as $field) {
            if (
                array_key_exists($field, $environment) &&
                is_bool($environment[$field])
            ) {
                $validated[$field] = $environment[$field];
            }
        }

        return $validated;
    }

    /** Verify the browser request origin and optional Fetch Metadata. */
    private function isSameOriginRequest(WP_REST_Request $request): bool
    {
        $origin = $this->normalizeOrigin(
            (string)$request->get_header('origin')
        );

        if ($origin === '') {
            return false;
        }

        $allowedOrigins = [
            $this->normalizeOrigin(home_url('/')),
            $this->normalizeOrigin(site_url('/')),
            $this->getCurrentRequestOrigin(),
        ];

        $allowedOrigins = array_values(array_filter($allowedOrigins));

        if (!in_array($origin, $allowedOrigins, true)) {
            return false;
        }

        $fetchSite = (string)$request->get_header('sec-fetch-site');
        $fetchMode = (string)$request->get_header('sec-fetch-mode');
        $fetchDest = (string)$request->get_header('sec-fetch-dest');

        if ($fetchSite !== '' && $fetchSite !== 'same-origin') {
            return false;
        }

        if (
            $fetchMode !== '' &&
            !in_array($fetchMode, ['cors', 'no-cors'], true)
        ) {
            return false;
        }

        if ($fetchDest !== '' && $fetchDest !== 'empty') {
            return false;
        }

        return true;
    }

    /** Get the origin from the current server request host. */
    private function getCurrentRequestOrigin(): string
    {
        if (
            !isset($_SERVER['HTTP_HOST']) ||
            !is_string($_SERVER['HTTP_HOST'])
        ) {
            return '';
        }

        $host = strtolower(sanitize_text_field(wp_unslash($_SERVER['HTTP_HOST'])));

        if (!preg_match('/\A[a-z0-9.-]+(?::\d{1,5})?\z/', $host)) {
            $host = '';
        }

        $scheme = is_ssl() ? 'https' : 'http';

        return $this->normalizeOrigin($scheme . '://' . $host);
    }

    /** Normalize an HTTP origin for strict comparison. */
    private function normalizeOrigin(string $url): string
    {
        $parts = wp_parse_url(trim($url));

        if (
            !is_array($parts) ||
            empty($parts['scheme']) ||
            empty($parts['host']) ||
            isset($parts['user']) ||
            isset($parts['pass']) ||
            array_key_exists('query', $parts) ||
            array_key_exists('fragment', $parts) ||
            (
                isset($parts['path']) &&
                $parts['path'] !== '' &&
                $parts['path'] !== '/'
            )
        ) {
            return '';
        }

        $scheme = strtolower($parts['scheme']);
        $host   = strtolower(rtrim($parts['host'], '.'));
        $port   = isset($parts['port']) ? (int)$parts['port'] : null;

        if (!in_array($scheme, ['http', 'https'], true)) {
            return '';
        }

        if (
            $host === '' ||
            preg_match('/[\s\/?#@\\\\]/', $host)
        ) {
            return '';
        }

        if (
            $port !== null &&
            ($port < 1 || $port > 65535)
        ) {
            return '';
        }

        if (
            ($scheme === 'http' && $port === 80) ||
            ($scheme === 'https' && $port === 443)
        ) {
            $port = null;
        }

        return $scheme . '://' . $host . (
            $port !== null ? ':' . $port : ''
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