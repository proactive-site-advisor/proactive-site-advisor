<?php

namespace ProactiveSiteAdvisor\Services\Frontend\Traffic\Signals\Fingerprint;

use ProactiveSiteAdvisor\Services\Frontend\Traffic\Contracts\ScoreSignalInterface;
use ProactiveSiteAdvisor\Services\Frontend\Traffic\Helpers\BrowserHelper;
use ProactiveSiteAdvisor\Services\Frontend\Traffic\Helpers\ClientHintsHelper;
use ProactiveSiteAdvisor\Services\Frontend\Traffic\Helpers\HeaderReader;

if (!defined('ABSPATH')) {
    exit;
}

/**
 * Analyzes Sec-Fetch-* headers for bot detection.
 *
 * @package ProactiveSiteAdvisor\Services\Frontend\Traffic\Signals\Fingerprint
 * @since   1.0.0
 */
class FetchHeadersSignal implements ScoreSignalInterface
{
    /** Score values for individual signals. */
    private const SCORE_SCANNER_CLIENT_HINTS = 3;
    private const SCORE_NAVIGATION_MISMATCH  = 3;
    private const SCORE_EXPLICIT_NON_USER    = 3;

    /** {@inheritDoc} */
    public function getScore(): int
    {
        $score = 0;
        $ua    = HeaderReader::getUserAgent();

        if ($this->isScannerClientHints($ua)) {
            $score += self::SCORE_SCANNER_CLIENT_HINTS;
        }

        if ($this->hasNavigationMismatch()) {
            $score += self::SCORE_NAVIGATION_MISMATCH;
        }

        if ($this->hasExplicitNonUserNavigation($ua)) {
            $score += self::SCORE_EXPLICIT_NON_USER;
        }

        return $score;
    }

    /** Checks if the request is a scanner based on client hints and referrer. */
    private function isScannerClientHints(string $ua): bool
    {
        if (!ClientHintsHelper::hasInvalidClientHints($ua)) {
            return false;
        }

        if (HeaderReader::getReferer() !== '') {
            return false;
        }

        $site = HeaderReader::getSecFetchSite();

        return $site === '' || $site === 'none';
    }

    /**
     * Checks for contradictory Fetch Metadata values on document navigation.
     * Requests without sufficient metadata are not penalized.
     */
    private function hasNavigationMismatch(): bool
    {
        $mode = HeaderReader::getSecFetchMode();
        $dest = HeaderReader::getSecFetchDest();

        if ($mode === '' && $dest === '') {
            return false;
        }

        if ($dest === 'document' && $mode !== 'navigate') {
            return true;
        }

        if ($mode === 'navigate' && $dest === '') {
            return true;
        }

        return false;
    }

    /** Checks for an explicitly non-user-initiated document navigation. */
    private function hasExplicitNonUserNavigation(string $ua): bool
    {
        if (!BrowserHelper::isModernChromeFamily($ua)
            && !BrowserHelper::isModernFirefox($ua)) {
            return false;
        }

        $mode = HeaderReader::getSecFetchMode();
        $dest = HeaderReader::getSecFetchDest();
        $user = HeaderReader::getSecFetchUser();

        return $mode === 'navigate'
            && $dest === 'document'
            && $user === '?0';
    }
}