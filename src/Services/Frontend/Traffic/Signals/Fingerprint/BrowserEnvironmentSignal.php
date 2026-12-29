<?php

namespace ProactiveSiteAdvisor\Services\Frontend\Traffic\Signals\Fingerprint;

use ProactiveSiteAdvisor\Services\Frontend\Traffic\Contracts\BotSignalInterface;
use ProactiveSiteAdvisor\Services\Frontend\Traffic\Contracts\ScoreSignalInterface;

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

    /** Maximum suspicion score. */
    private const MAX_SCORE = 3;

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
        return ($this->environment['automation_detected'] ?? false) === true;
    }

    /** Returns a suspicion score for invalid browser environment properties. */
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

        return min($score, self::MAX_SCORE);
    }
}
