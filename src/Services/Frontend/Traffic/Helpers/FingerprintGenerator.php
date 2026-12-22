<?php

namespace ProactiveSiteAdvisor\Services\Frontend\Traffic\Helpers;

if (!defined('ABSPATH')) {
    exit;
}

/**
 * Generates a fingerprint from client IP, User-Agent, and client hints.
 *
 * @package ProactiveSiteAdvisor\Services\Frontend\Traffic\Helpers
 * @since   1.2.9
 */
class FingerprintGenerator
{
    /** Generate a fingerprint from client request information. */
    public static function generate(): string
    {
        return md5(implode('|', [
            ClientIpResolver::getClientIp(),
            HeaderReader::getUserAgent(),
            HeaderReader::getAcceptLanguage(),
            HeaderReader::getSecChUa(),
        ]));
    }
}