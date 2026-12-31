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
    /** Score assigned to a User-Agent mismatch. */
    private const USER_AGENT_MISMATCH_SCORE = 1;

    /** Validated client environment evidence. */
    private array $environment;

    /** Initialize the signal with validated client environment evidence. */
    public function __construct(array $environment = [])
    {
        $this->environment = $environment;
    }

    /** {@inheritDoc} */
    public function isBot(): bool
    {
        return (
            ($this->environment['automation_detected'] ?? false) === true ||
            ($this->environment['webdriver_detected'] ?? false) === true ||
            ($this->environment['screen_valid'] ?? true) === false ||
            ($this->environment['viewport_valid'] ?? true) === false ||
            ($this->environment['languages_present'] ?? true) === false
        );
    }

    /** {@inheritDoc} */
    public function getScore(): int
    {
        return $this->hasUserAgentMismatch()
            ? self::USER_AGENT_MISMATCH_SCORE
            : 0;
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

        return strcasecmp(
                trim($clientUserAgent),
                trim($httpUserAgent)
            ) !== 0;
    }
}