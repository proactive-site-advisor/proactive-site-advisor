<?php

namespace ProactiveSiteAdvisor\Services\Frontend\Traffic\Signals\Fingerprint;

use ProactiveSiteAdvisor\Services\Frontend\Traffic\Contracts\BotSignalInterface;
use ProactiveSiteAdvisor\Services\Frontend\Traffic\Contracts\ScoreSignalInterface;
use ProactiveSiteAdvisor\Services\Frontend\Traffic\Helpers\HeaderReader;

if (!defined('ABSPATH')) {
    exit;
}

/**
 * Analyzes client-side browser environment evidence.
 *
 * @package ProactiveSiteAdvisor\Services\Frontend\Traffic\Signals\Fingerprint
 * @since   1.3.0
 */
class BrowserEnvironmentSignal implements BotSignalInterface, ScoreSignalInterface
{
    /** Score assigned to each invalid browser environment property. */
    private const INVALID_PROPERTY_SCORE = 1;

    /** Score assigned to a User-Agent mismatch. */
    private const USER_AGENT_MISMATCH_SCORE = 1;

    /** Maximum suspicion score. */
    private const MAX_SCORE = 4;

    /** Validated client environment evidence. */
    private array $environment;

    /** Initialize the signal with validated client environment evidence. */
    public function __construct(array $environment = [])
    {
        $this->environment = $environment;
    }

    /** Detects explicit browser automation evidence. */
    public function isBot(): bool
    {
        return (
            ($this->environment['automation_detected'] ?? false) === true ||
            ($this->environment['webdriver_detected'] ?? false) === true
        );
    }

    /** Returns a suspicion score for browser environment inconsistencies. */
    public function getScore(): int
    {
        $score = 0;

        $properties = [
            'screen_valid',
            'viewport_valid',
            'languages_present',
        ];

        foreach ($properties as $property) {
            if (
                array_key_exists($property, $this->environment) &&
                $this->environment[$property] === false
            ) {
                $score += self::INVALID_PROPERTY_SCORE;
            }
        }

        if ($this->hasUserAgentMismatch()) {
            $score += self::USER_AGENT_MISMATCH_SCORE;
        }

        return min($score, self::MAX_SCORE);
    }

    /** Checks whether HTTP and client User-Agent values differ. */
    private function hasUserAgentMismatch(): bool
    {
        $clientUserAgent = $this->environment['user_agent'] ?? '';
        $httpUserAgent   = HeaderReader::getUserAgent();

        if (
            !is_string($clientUserAgent) ||
            trim($clientUserAgent) === '' ||
            trim($httpUserAgent) === ''
        ) {
            return false;
        }

        return strcasecmp(trim($clientUserAgent), trim($httpUserAgent)) !== 0;
    }
}