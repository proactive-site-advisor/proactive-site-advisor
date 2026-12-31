<?php

namespace ProactiveSiteAdvisor\Services\Frontend\Traffic\Signals;

use ProactiveSiteAdvisor\Services\Frontend\Traffic\Contracts\BotSignalInterface;
use ProactiveSiteAdvisor\Services\Frontend\Traffic\Helpers\DataLoader;
use ProactiveSiteAdvisor\Services\Frontend\Traffic\Helpers\HeaderReader;

if (!defined('ABSPATH')) {
    exit;
}

/**
 * Detects bots based on User-Agent analysis.
 *
 * @package ProactiveSiteAdvisor\Services\Frontend\Traffic\Signals
 * @since   1.0.0
 */
class BotAgentSignal implements BotSignalInterface
{
    /** Cached custom bot patterns. */
    private static ?array $customPatterns = null;

    /** Maximum length for normalized bot name. */
    private const MAX_BOT_NAME_LENGTH = 60;

    /** Validated client-side User-Agent. */
    private string $clientUserAgent;

    /** Initialize the signal with optional client environment evidence. */
    public function __construct(array $environment = [])
    {
        $userAgent = $environment['user_agent'] ?? '';

        $this->clientUserAgent = is_string($userAgent)
            ? trim($userAgent)
            : '';
    }

    /** {@inheritDoc} */
    public function isBot(): bool
    {
        $httpUserAgent = HeaderReader::getUserAgent();

        if (self::isBotUserAgent($httpUserAgent)) {
            return true;
        }

        return (
            $this->clientUserAgent !== '' &&
            self::isBotUserAgent($this->clientUserAgent)
        );
    }

    /** Returns detected bot name. */
    public static function getBotName(?string $clientUserAgent = null): ?string
    {
        $name = self::matchBotName();

        if ($name !== null) {
            return self::normalizeBotName($name);
        }

        if ($clientUserAgent !== null && $clientUserAgent !== '') {
            $name = self::matchBotName($clientUserAgent);

            if ($name !== null) {
                return self::normalizeBotName($name);
            }
        }

        if (self::hasEmptyUserAgent()) {
            return 'unknown';
        }

        return null;
    }

    /** Runs the complete bot User-Agent detection logic. */
    private static function isBotUserAgent(string $ua): bool
    {
        if ($ua === '') {
            return true;
        }

        if (self::matchBotName($ua) !== null) {
            return true;
        }

        if (self::hasSuspiciousTypos($ua)) {
            return true;
        }

        return self::isHeadless($ua);
    }

    /** Matches bot name from User-Agent. */
    private static function matchBotName(?string $ua = null): ?string
    {
        $ua = $ua ?? HeaderReader::getUserAgent();

        static $pattern = null;

        if ($pattern === null) {
            $pattern = DataLoader::loadBotPatterns();
        }

        if (is_string($pattern) && $pattern !== '') {
            $result = preg_match($pattern, $ua, $matches);

            if ($result === 1) {
                return $matches[1] ?? $matches[0] ?? null;
            }
        }

        $custom = self::matchCustomPattern($ua);

        return $custom ?? self::matchBotNameFallback($ua);
    }


    /** Fallback detection using keyword list. */
    private static function matchBotNameFallback(string $ua): ?string
    {
        $keywords = [
            'python-requests', 'go-http-client', 'mediapartners',
            'crawler', 'spider', 'scanner', 'validator', 'checkerbot',
            'monitorbot', 'headless', 'slurp', 'crawl', 'curl', 'wget',
            'python', 'okhttp', 'libwww', 'perl', 'java', 'scraper',
            'harvest', 'fetcher', 'extractor', 'grabber', 'PHP/',
            'Apache-HttpClient', 'axios', 'node-fetch',
            'HttpClient', 'python-httpx', 'lightpanda',
            'bingvideopreview', 'bot',
        ];

        /**
         * Filters bot fallback keywords.
         *
         * @param string[] $keywords
         * @since  1.0.0
         */
        $keywords = apply_filters('proactive_site_advisor_bot_fallback_keywords', $keywords);

        if (!is_array($keywords)) {
            $keywords = [];
        }

        $isCubot = stripos($ua, 'cubot') !== false;

        foreach ($keywords as $kw) {
            if (!is_string($kw)) {
                continue;
            }

            if ($isCubot && strcasecmp($kw, 'bot') === 0) {
                continue;
            }

            if (stripos($ua, $kw) !== false) {
                return $kw;
            }
        }

        return null;
    }

    /** Matches custom bot patterns. */
    private static function matchCustomPattern(string $ua): ?string
    {
        foreach (self::getCustomPatterns() as $pattern) {
            if (preg_match('/^\/.*\/[imsxu]*$/', $pattern)) {
                if (@preg_match($pattern, $ua) === 1) {
                    return $pattern;
                }

                continue;
            }

            if (stripos($ua, $pattern) !== false) {
                return $pattern;
            }
        }

        return null;
    }

    /** Checks if User-Agent is empty. */
    private static function hasEmptyUserAgent(?string $ua = null): bool
    {
        $ua = $ua ?? HeaderReader::getUserAgent();

        return $ua === '';
    }

    /** Checks for suspicious typos in User-Agent. */
    private static function hasSuspiciousTypos(?string $ua = null): bool
    {
        $ua = $ua ?? HeaderReader::getUserAgent();

        $typos = [
            'Mozlila', 'Bulid', 'Moblie', 'Appel', 'Windwos',
            'Andriod', 'Safri', 'Chrmoe', 'Gogle'
        ];

        /**
         * Filters suspicious User-Agent typos.
         *
         * @param string[] $typos
         * @since  1.0.0
         */
        $typos = apply_filters('proactive_site_advisor_suspicious_ua_typos', $typos);

        if (!is_array($typos)) {
            $typos = [];
        }

        foreach ($typos as $typo) {
            if (is_string($typo) && stripos($ua, $typo) !== false) {
                return true;
            }
        }

        return false;
    }

    /** Checks for headless browser indicators. */
    private static function isHeadless(?string $ua = null): bool
    {
        $ua = $ua ?? HeaderReader::getUserAgent();

        $patterns = [
            'HeadlessChrome',
            'PhantomJS',
            'Puppeteer',
            'Selenium',
            'Playwright',
            'Headless',
            'Electron',
            'CefSharp',
            'QtWebEngine',
            'NW.js',
        ];

        /**
         * Filters headless browser patterns.
         *
         * @param string[] $patterns
         * @since 1.0.0
         */
        $patterns = apply_filters('proactive_site_advisor_headless_patterns', $patterns);

        if (!is_array($patterns)) {
            $patterns = [];
        }

        foreach ($patterns as $pattern) {
            if (is_string($pattern) && stripos($ua, $pattern) !== false) {
                return true;
            }
        }

        return false;
    }

    /** Normalizes bot name. */
    private static function normalizeBotName(string $name): string
    {
        $name = trim($name);
        $name = preg_replace('/[\s\-_.]+/', ' ', $name);
        $name = preg_replace('/\s+/', ' ', $name);
        $name = trim($name);

        if (function_exists('mb_strlen')) {
            if (mb_strlen($name) > self::MAX_BOT_NAME_LENGTH) {
                $name = mb_substr($name, 0, self::MAX_BOT_NAME_LENGTH);
            }
        } elseif (strlen($name) > self::MAX_BOT_NAME_LENGTH) {
            $name = substr($name, 0, self::MAX_BOT_NAME_LENGTH);
        }

        return $name !== '' ? $name : 'unknown';
    }

    /** Returns custom bot patterns from filter. */
    private static function getCustomPatterns(): array
    {
        if (self::$customPatterns !== null) {
            return self::$customPatterns;
        }

        /**
         * Filters custom bot patterns.
         *
         * @param string[] $patterns
         * @since  1.0.0
         */
        $patterns = apply_filters('proactive_site_advisor_custom_bot_patterns', []);

        if (!is_array($patterns)) {
            $patterns = [];
        }

        self::$customPatterns = array_values(array_filter(
            array_map('trim', $patterns),
            static fn(string $pattern): bool => $pattern !== ''
        ));

        return self::$customPatterns;
    }
}