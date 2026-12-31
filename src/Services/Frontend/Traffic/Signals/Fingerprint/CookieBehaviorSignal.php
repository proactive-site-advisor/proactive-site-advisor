<?php

namespace ProactiveSiteAdvisor\Services\Frontend\Traffic\Signals\Fingerprint;

use ProactiveSiteAdvisor\Services\Frontend\Traffic\Contracts\ScoreSignalInterface;
use ProactiveSiteAdvisor\Services\Frontend\Traffic\Helpers\HeaderReader;

if (!defined('ABSPATH')) {
    exit;
}

/**
 * Analyzes Cookie header structure and behavior for bot detection.
 *
 * @package ProactiveSiteAdvisor\Services\Frontend\Traffic\Signals\Fingerprint
 * @since   1.0.0
 */
class CookieBehaviorSignal implements ScoreSignalInterface
{
    /** Score values. */
    private const SCORE_MALFORMED_COOKIE = 2;
    private const SCORE_EXCESSIVE_COOKIE = 1;

    /** Maximum cookie count threshold. */
    private const MAX_COOKIE_COUNT = 50;

    /** {@inheritDoc} */
    public function getScore(): int
    {
        $cookie = HeaderReader::getCookie();

        if ($cookie === '') {
            return 0;
        }

        $score        = 0;
        $cookieCount  = 0;
        $hasMalformed = false;

        foreach (explode(';', $cookie) as $item) {
            $item = trim($item);

            if ($item === '') {
                continue;
            }

            if (!$this->isValidCookiePair($item)) {
                $hasMalformed = true;
                continue;
            }

            $cookieCount++;
        }

        if ($hasMalformed) {
            $score += self::SCORE_MALFORMED_COOKIE;
        }

        if ($cookieCount > self::MAX_COOKIE_COUNT) {
            $score += self::SCORE_EXCESSIVE_COOKIE;
        }

        return $score;
    }

    /** Checks whether a cookie item has a valid name=value structure. */
    private function isValidCookiePair(string $cookie): bool
    {
        $separator = strpos($cookie, '=');

        if ($separator === false) {
            return false;
        }

        $name = trim(substr($cookie, 0, $separator));

        if ($name === '') {
            return false;
        }

        return preg_match(
                '/^[!#$%&\'*+\-.^_`|~0-9A-Za-z]+$/D',
                $name
            ) === 1;
    }
}