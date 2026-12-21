<?php

namespace ProactiveSiteAdvisor\Services\Frontend\Traffic\Helpers;

if (!defined('ABSPATH')) {
    exit;
}

/**
 * Resolves the real client IP through trusted proxies and Cloudflare.
 *
 * @package ProactiveSiteAdvisor\Services\Frontend\Traffic\Helpers
 * @since   1.2.9
 */
class ClientIpResolver
{
    /** Maximum allowed length of the X-Forwarded-For header value. */
    private const MAX_FORWARDED_FOR_LENGTH = 2048;

    /** Maximum number of hops allowed in the X-Forwarded-For chain. */
    private const MAX_FORWARDED_FOR_HOPS = 20;

    /** Cached trusted proxy IP ranges. */
    private static ?array $trustedProxyRanges = null;

    /** Cached Cloudflare IP ranges. */
    private static ?array $cloudflareIpRanges = null;

    /** Get the actual client IP address. */
    public static function getClientIp(): string
    {
        $remoteIp = IpAddressHelper::normalize(self::getServerValue());

        if ($remoteIp === '') {
            return 'unknown';
        }

        if (!self::isTrustedProxy($remoteIp)) {
            return $remoteIp;
        }

        if (self::isCloudflareProxy($remoteIp)) {
            $clientIp = IpAddressHelper::normalize(HeaderReader::getCfConnectingIp());

            if ($clientIp !== '') {
                return $clientIp;
            }
        }

        $clientIp = self::getForwardedClientIp();

        if ($clientIp !== '') {
            return $clientIp;
        }

        $clientIp = IpAddressHelper::normalize(HeaderReader::getXRealIp());

        return $clientIp !== '' ? $clientIp : $remoteIp;
    }

    /** Resolve the client IP from the X-Forwarded-For header. */
    private static function getForwardedClientIp(): string
    {
        $forwardedFor = HeaderReader::getXForwardedFor();

        if ($forwardedFor === '' || strlen($forwardedFor) > self::MAX_FORWARDED_FOR_LENGTH) {
            return '';
        }

        $forwardedIps = explode(',', $forwardedFor);

        if (count($forwardedIps) > self::MAX_FORWARDED_FOR_HOPS) {
            return '';
        }

        for ($i = count($forwardedIps) - 1; $i >= 0; $i--) {
            $ip = IpAddressHelper::normalize(trim($forwardedIps[$i]));

            if ($ip === '') {
                return '';
            }

            if (!self::isTrustedProxy($ip)) {
                return $ip;
            }
        }

        return '';
    }

    /** Check whether an IP address belongs to a trusted proxy. */
    private static function isTrustedProxy(string $ip): bool
    {
        if (self::isCloudflareProxy($ip)) {
            return true;
        }

        foreach (self::getTrustedProxyRanges() as $range) {
            if (IpAddressHelper::isInRange($ip, $range)) {
                return true;
            }
        }

        return false;
    }

    /** Check whether an IP address belongs to Cloudflare. */
    private static function isCloudflareProxy(string $ip): bool
    {
        foreach (self::getCloudflareIpRanges() as $range) {
            if (IpAddressHelper::isInRange($ip, $range)) {
                return true;
            }
        }

        return false;
    }

    /** Get the configured trusted proxy IP ranges. */
    private static function getTrustedProxyRanges(): array
    {
        if (self::$trustedProxyRanges !== null) {
            return self::$trustedProxyRanges;
        }

        $defaultRanges = DataLoader::loadTrustedProxyIpRanges();

        $ranges = apply_filters(
            'proactive_site_advisor_trusted_proxy_ip_ranges',
            $defaultRanges
        );

        if (!is_array($ranges)) {
            $ranges = $defaultRanges;
        }

        self::$trustedProxyRanges = self::normalizeRanges($ranges);

        return self::$trustedProxyRanges;
    }

    /** Get the configured Cloudflare IP ranges. */
    private static function getCloudflareIpRanges(): array
    {
        if (self::$cloudflareIpRanges !== null) {
            return self::$cloudflareIpRanges;
        }

        $defaultRanges = DataLoader::loadCloudflareIpRanges();

        $ranges = apply_filters(
            'proactive_site_advisor_cloudflare_ip_ranges',
            $defaultRanges
        );

        if (!is_array($ranges)) {
            $ranges = $defaultRanges;
        }

        self::$cloudflareIpRanges = self::normalizeRanges($ranges);

        return self::$cloudflareIpRanges;
    }

    /** Normalize and deduplicate a list of IP ranges. */
    private static function normalizeRanges(array $ranges): array
    {
        $normalizedRanges = [];

        foreach ($ranges as $range) {
            if (!is_string($range)) {
                continue;
            }

            $normalizedRange = IpAddressHelper::normalizeRange($range);

            if ($normalizedRange !== '') {
                $normalizedRanges[] = $normalizedRange;
            }
        }

        return array_values(array_unique($normalizedRanges));
    }

    /** Read a server value safely. */
    private static function getServerValue(): string
    {
        if (!isset($_SERVER['REMOTE_ADDR']) || !is_string($_SERVER['REMOTE_ADDR'])) {
            return '';
        }

        // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- IP address is validated and normalized by IpAddressHelper::normalize().
        return wp_unslash($_SERVER['REMOTE_ADDR']);
    }
}
