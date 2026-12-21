<?php

namespace ProactiveSiteAdvisor\Services\Frontend\Traffic\Helpers;

if (!defined('ABSPATH')) {
    exit;
}

/**
 * Normalizes IP addresses and evaluates CIDR membership.
 *
 * @package ProactiveSiteAdvisor\Services\Frontend\Traffic\Helpers
 * @since   1.2.9
 */
class IpAddressHelper
{
    /** Normalize an IP address and convert IPv4-mapped IPv6 addresses to IPv4. */
    public static function normalize(string $ip): string
    {
        $ip = trim($ip);

        if ($ip === '') {
            return '';
        }

        $packedIp = @inet_pton($ip);

        if ($packedIp === false) {
            return '';
        }

        if (strlen($packedIp) === 16 && strpos($packedIp, str_repeat("\0", 10) . "\xff\xff") === 0) {
            $packedIp = substr($packedIp, 12);
        }

        $normalizedIp = @inet_ntop($packedIp);

        return $normalizedIp !== false ? strtolower($normalizedIp) : '';
    }

    /** Normalize and validate an IP range in CIDR notation. */
    public static function normalizeRange(string $range): string
    {
        $range = trim($range);

        if ($range === '') {
            return '';
        }

        $parts = explode('/', $range, 2);
        $ip    = self::normalize($parts[0]);

        if ($ip === '') {
            return '';
        }

        $packedIp = @inet_pton($ip);

        if ($packedIp === false) {
            return '';
        }

        $maxPrefix = strlen($packedIp) * 8;
        $prefix    = $maxPrefix;

        if (isset($parts[1])) {
            if ($parts[1] === '' || !ctype_digit($parts[1])) {
                return '';
            }

            $prefix = (int)$parts[1];

            if ($prefix < 0 || $prefix > $maxPrefix) {
                return '';
            }
        }

        return $ip . '/' . $prefix;
    }

    /** Check whether an IP address is publicly routable. */
    public static function isPublic(string $ip): bool
    {
        $ip = self::normalize($ip);

        if ($ip === '') {
            return false;
        }

        return filter_var(
                $ip,
                FILTER_VALIDATE_IP,
                FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE
            ) !== false;
    }

    /** Check whether an IP address belongs to a CIDR range. */
    public static function isInRange(string $ip, string $range): bool
    {
        $ip    = self::normalize($ip);
        $range = self::normalizeRange($range);

        if ($ip === '' || $range === '') {
            return false;
        }

        [$networkIp, $prefix] = explode('/', $range, 2);

        $packedIp      = @inet_pton($ip);
        $packedNetwork = @inet_pton($networkIp);

        if ($packedIp === false || $packedNetwork === false) {
            return false;
        }

        if (strlen($packedIp) !== strlen($packedNetwork)) {
            return false;
        }

        $prefix        = (int)$prefix;
        $fullBytes     = intdiv($prefix, 8);
        $remainingBits = $prefix % 8;

        if ($fullBytes > 0 && strpos($packedIp, substr($packedNetwork, 0, $fullBytes)) !== 0) {
            return false;
        }

        if ($remainingBits === 0) {
            return true;
        }

        $mask = (0xff << (8 - $remainingBits)) & 0xff;

        return (ord($packedIp[$fullBytes]) & $mask) === (ord($packedNetwork[$fullBytes]) & $mask);
    }
}
