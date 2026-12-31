<?php

namespace ProactiveSiteAdvisor\Services\Frontend\Traffic\Signals;

use ProactiveSiteAdvisor\Services\Frontend\Traffic\Contracts\ScoreSignalInterface;
use ProactiveSiteAdvisor\Services\Frontend\Traffic\Helpers\DataLoader;
use ProactiveSiteAdvisor\Services\Frontend\Traffic\Helpers\HeaderReader;

if (!defined('ABSPATH')) {
    exit;
}

/**
 * Analyzes browser name and version for bot detection.
 *
 * @package ProactiveSiteAdvisor\Services\Frontend\Traffic\Signals
 * @since   1.0.0
 */
class BrowserNameSignal implements ScoreSignalInterface
{
    /** Cached browser allowlist. */
    private static ?array $allowlist = null;

    /** Version thresholds for browser plausibility scoring. */
    private const OLD_VERSION_THRESHOLD   = 60;
    private const AGING_VERSION_THRESHOLD = 80;

    /** Score values for different browser age brackets. */
    private const SCORE_AGING_VERSION        = 1;
    private const SCORE_OLD_VERSION          = 1;
    private const SCORE_UNKNOWN_BROWSER_NAME = 1;

    /** Browsers tracked for version-based plausibility scoring. */
    private const TRACKED_BROWSERS = ['Chrome', 'Edge', 'Opera', 'Firefox'];

    /** {@inheritDoc} */
    public function getScore(): int
    {
        $ua = HeaderReader::getUserAgent();

        // Empty User-Agent is handled by BotAgentSignal.
        if ($ua === '') {
            return 0;
        }

        $parsed = $this->parseUserAgent($ua);
        $score  = 0;

        if ($this->isInvalidBrowserName($parsed['browser'])) {
            $score += self::SCORE_UNKNOWN_BROWSER_NAME;
        }

        $score += $this->getVersionScore($parsed);

        return $score;
    }

    /** Checks whether the parsed browser name is missing from the allowlist. */
    private function isInvalidBrowserName(string $browser): bool
    {
        if ($browser === '') {
            return true;
        }

        return !in_array($browser, $this->getAllowlist(), true);
    }

    /** Calculates score based on browser version age. */
    private function getVersionScore(array $parsed): int
    {
        if ($parsed['browser'] === '' || $parsed['version'] === '') {
            return 0;
        }

        if (!in_array($parsed['browser'], self::TRACKED_BROWSERS, true)) {
            return 0;
        }

        $major = (int)explode('.', $parsed['version'])[0];

        if ($major <= 0) {
            return 0;
        }

        if ($major < self::OLD_VERSION_THRESHOLD) {
            return self::SCORE_OLD_VERSION + self::SCORE_AGING_VERSION;
        }

        if ($major < self::AGING_VERSION_THRESHOLD) {
            return self::SCORE_AGING_VERSION;
        }

        return 0;
    }

    /** Parses supported browser names and versions from User-Agent. */
    private function parseUserAgent(string $ua): array
    {
        $browser = '';
        $version = '';

        $patterns = [
            '/HeadlessChrome\/([\d.]+)/i'           => 'HeadlessChrome',
            '/SamsungBrowser\/([\d.]+)/i'           => 'SamsungBrowser',
            '/YaBrowser\/([\d.]+)/i'                => 'YaBrowser',
            '/Vivaldi\/([\d.]+)/i'                  => 'Vivaldi',
            '/Whale\/([\d.]+)/i'                    => 'Whale',
            '/(?:Edg(?:A|iOS)?|Edge)\/([\d.]+)/i'   => 'Edge',
            '/OPR\/([\d.]+)/i'                      => 'Opera',
            '/CriOS\/([\d.]+)/i'                    => 'Chrome',
            '/FxiOS\/([\d.]+)/i'                    => 'Firefox',
            '/IEMobile\/([\d.]+)/i'                 => 'IEMobile',
            '/UCBrowser\/([\d.]+)/i'                => 'UCBrowser',
            '/Puffin\/([\d.]+)/i'                   => 'Puffin',
            '/OculusBrowser\/([\d.]+)/i'            => 'OculusBrowser',
            '/TizenBrowser\/([\d.]+)/i'             => 'TizenBrowser',
            '/Silk\/([\d.]+)/i'                     => 'Silk',
            '/Midori\/([\d.]+)/i'                   => 'Midori',
            '/SailfishBrowser\/([\d.]+)/i'          => 'SailfishBrowser',
            '/XiaoMi\/MiuiBrowser\/([\d.]+)/i'      => 'XiaoMi/MiuiBrowser',
            '/YaApp_Android\/([\d.]+)/i'            => 'YaApp_Android',
            '/NintendoBrowser\/([\d.]+)/i'          => 'NintendoBrowser',
            '/BlackBerry[^\/]*\/([\d.]+)/i'         => 'BlackBerry Browser',
            '/NetFront\/([\d.]+)/i'                 => 'NetFront',
            '/Camino\/([\d.]+)/i'                   => 'Camino',
            '/Kindle Fire\/([\d.]+)/i'              => 'Kindle Fire',
            '/Kindle\/([\d.]+)/i'                   => 'Kindle',
            '/Iceweasel\/([\d.]+)/i'                => 'Iceweasel',
            '/IceCat\/([\d.]+)/i'                   => 'IceCat',
            '/Firefox\/([\d.]+)/i'                  => 'Firefox',
            '/MSIE\s+([\d.]+)/i'                    => 'MSIE',
            '/Trident\/([\d.]+)/i'                  => 'Trident',
            '/Chrome\/([\d.]+)/i'                   => 'Chrome',
            '/Valve Steam Tenfoot/i'                => 'Valve Steam Tenfoot',
            '/Opera(?: Mini)?\/([\d.]+)/i'          => 'Opera',
            '/Android.*Version\/([\d.]+).*Safari/i' => 'Android Browser',
            '/Version\/([\d.]+).*Safari/i'          => 'Safari',
        ];

        foreach ($patterns as $pattern => $name) {
            if (preg_match($pattern, $ua, $matches)) {
                $browser = $name;
                $version = $matches[1] ?? '';
                break;
            }
        }

        return [
            'browser' => $browser,
            'version' => $version,
        ];
    }

    /** Returns browser allowlist. */
    private function getAllowlist(): array
    {
        if (self::$allowlist !== null) {
            return self::$allowlist;
        }

        self::$allowlist = DataLoader::loadBrowserAllowlist();

        /**
         * Filters browser allowlist.
         *
         * @param string[] $allowlist
         * @since  1.0.0
         */
        self::$allowlist = apply_filters(
            'proactive_site_advisor_browser_allowlist',
            self::$allowlist
        );

        if (!is_array(self::$allowlist)) {
            self::$allowlist = [];
        }

        return self::$allowlist;
    }
}