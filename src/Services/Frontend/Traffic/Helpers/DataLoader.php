<?php

namespace ProactiveSiteAdvisor\Services\Frontend\Traffic\Helpers;

if (!defined('ABSPATH')) {
    exit;
}

/**
 * Centralized data file loader with runtime caching.
 *
 * @package ProactiveSiteAdvisor\Services\Frontend\Traffic\Helpers
 * @since   1.0.0
 */
class DataLoader
{
    /** Runtime cache for loaded data. */
    private static array $cache = [];

    /** Load bot patterns from data file. */
    public static function loadBotPatterns(): ?string
    {
        return self::loadFile('bot-patterns.php');
    }

    /** Load browser patterns from data file. */
    public static function loadBrowserPatterns(): ?string
    {
        return self::loadFile('browser-patterns.php');
    }

    /** Load browser allowlist from data file. */
    public static function loadBrowserAllowlist(): array
    {
        $data = self::loadFile('browser-allowlist.php');

        return is_array($data) ? $data : [];
    }

    /** Load referrer spam list from data file. */
    public static function loadReferrerSpamList(): array
    {
        $data = self::loadFile('referrer-spam.php');

        return is_array($data) ? $data : [];
    }

    /** Load scanner 404 URL patterns from data file. */
    public static function loadScanner404Patterns(): array
    {
        $data = self::loadFile('scanner-404-patterns.php');

        return is_array($data) ? $data : [];
    }

    /** Load scanner probe patterns. */
    public static function loadScannerProbePatterns(): array
    {
        $data = self::loadFile('scanner-probe-patterns.php');

        return is_array($data) ? $data : [];
    }

    /** Load all trusted proxy IP ranges. */
    public static function loadTrustedProxyIpRanges(): array
    {
        $data = self::loadFile('ip-ranges.php');

        if (
            !is_array($data)
            || !isset($data['trusted_proxies'])
            || !is_array($data['trusted_proxies'])
        ) {
            return [];
        }

        return self::flattenIpRanges($data['trusted_proxies']);
    }

    /** Load Cloudflare IP ranges. */
    public static function loadCloudflareIpRanges(): array
    {
        $data = self::loadFile('ip-ranges.php');

        if (
            !is_array($data)
            || !isset($data['trusted_proxies']['cloudflare'])
            || !is_array($data['trusted_proxies']['cloudflare'])
        ) {
            return [];
        }

        return self::flattenIpRanges([
            $data['trusted_proxies']['cloudflare'],
        ]);
    }

    /** Load datacenter IP ranges. */
    public static function loadDatacenterIpRanges(): array
    {
        $data = self::loadFile('ip-ranges.php');

        if (
            !is_array($data)
            || !isset($data['datacenters'])
            || !is_array($data['datacenters'])
        ) {
            return [];
        }

        return self::flattenIpRanges($data['datacenters']);
    }

    /** Flatten provider IP ranges into a single list. */
    private static function flattenIpRanges(array $providers): array
    {
        $ranges = [];

        foreach ($providers as $providerRanges) {
            if (!is_array($providerRanges)) {
                continue;
            }

            foreach (['ipv4', 'ipv6'] as $family) {
                if (
                    !isset($providerRanges[$family])
                    || !is_array($providerRanges[$family])
                ) {
                    continue;
                }

                foreach ($providerRanges[$family] as $range) {
                    if (
                        is_string($range)
                        && trim($range) !== ''
                    ) {
                        $ranges[] = trim($range);
                    }
                }
            }
        }

        return array_values(array_unique($ranges));
    }

    /** Generic file loader with runtime caching. */
    private static function loadFile(string $filename)
    {
        if (array_key_exists($filename, self::$cache)) {
            return self::$cache[$filename];
        }

        $filePath = rtrim(
                PROACTIVE_SITE_ADVISOR_PATH,
                '/\\'
            ) . DIRECTORY_SEPARATOR . 'data' . DIRECTORY_SEPARATOR . $filename;

        if (!is_file($filePath) || !is_readable($filePath)) {
            self::$cache[$filename] = null;

            return null;
        }

        self::$cache[$filename] = require $filePath;

        return self::$cache[$filename];
    }
}
