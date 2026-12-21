<?php

namespace ProactiveSiteAdvisor\Services\Frontend\Traffic\Helpers;

if (!defined('ABSPATH')) {
    exit;
}

/**
 * Centralized HTTP header access with security sanitization.
 *
 * @package ProactiveSiteAdvisor\Services\Frontend\Traffic\Helpers
 * @since   1.0.0
 */
class HeaderReader
{
    /** Get the User-Agent header. */
    public static function getUserAgent(): string
    {
        return self::getHeader('HTTP_USER_AGENT');
    }

    /** Get the Accept header. */
    public static function getAccept(): string
    {
        return self::getHeader('HTTP_ACCEPT');
    }

    /** Get the Accept-Language header. */
    public static function getAcceptLanguage(): string
    {
        return self::getHeader('HTTP_ACCEPT_LANGUAGE');
    }

    /** Get the Accept-Encoding header. */
    public static function getAcceptEncoding(): string
    {
        return self::getHeader('HTTP_ACCEPT_ENCODING');
    }

    /** Get the Referer header. */
    public static function getReferer(): string
    {
        return self::getRawHeader('HTTP_REFERER');
    }

    /** Get the Sec-CH-UA header. */
    public static function getSecChUa(): string
    {
        return self::getHeader('HTTP_SEC_CH_UA');
    }

    /** Get the Sec-CH-UA-Mobile header. */
    public static function getSecChUaMobile(): string
    {
        return self::getHeader('HTTP_SEC_CH_UA_MOBILE');
    }

    /** Get the Sec-CH-UA-Platform header. */
    public static function getSecChUaPlatform(): string
    {
        return self::getHeader('HTTP_SEC_CH_UA_PLATFORM');
    }

    /** Get the Sec-Fetch-Site header. */
    public static function getSecFetchSite(): string
    {
        return self::getHeader('HTTP_SEC_FETCH_SITE');
    }

    /** Get the Sec-Fetch-Mode header. */
    public static function getSecFetchMode(): string
    {
        return self::getHeader('HTTP_SEC_FETCH_MODE');
    }

    /** Get the Sec-Fetch-Dest header. */
    public static function getSecFetchDest(): string
    {
        return self::getHeader('HTTP_SEC_FETCH_DEST');
    }

    /** Get the Sec-Fetch-User header. */
    public static function getSecFetchUser(): string
    {
        return self::getHeader('HTTP_SEC_FETCH_USER');
    }

    /** Get the Purpose header. */
    public static function getPurpose(): string
    {
        return self::getHeader('HTTP_PURPOSE');
    }

    /** Get the Sec-Purpose header. */
    public static function getSecPurpose(): string
    {
        return self::getHeader('HTTP_SEC_PURPOSE');
    }

    /** Get the Upgrade-Insecure-Requests header. */
    public static function getUpgradeInsecureRequests(): string
    {
        return self::getHeader('HTTP_UPGRADE_INSECURE_REQUESTS');
    }

    /** Get the Host header. */
    public static function getHost(): string
    {
        return self::getHeader('HTTP_HOST');
    }

    /** Get the Cookie header. */
    public static function getCookie(): string
    {
        return self::getHeader('HTTP_COOKIE');
    }

    /** Get the CF-Connecting-IP header. */
    public static function getCfConnectingIp(): string
    {
        return self::getHeader('HTTP_CF_CONNECTING_IP');
    }

    /** Get the X-Forwarded-For header. */
    public static function getXForwardedFor(): string
    {
        return self::getHeader('HTTP_X_FORWARDED_FOR');
    }

    /** Get the X-Real-IP header. */
    public static function getXRealIp(): string
    {
        return self::getHeader('HTTP_X_REAL_IP');
    }

    /** Get the Signature-Input header. */
    public static function getSignatureInput(): string
    {
        return self::getRawHeader('HTTP_SIGNATURE_INPUT');
    }

    /** Get the Signature header. */
    public static function getSignature(): string
    {
        return self::getRawHeader('HTTP_SIGNATURE');
    }

    /** Get the Upgrade header. */
    public static function getUpgrade(): string
    {
        return self::getHeader('HTTP_UPGRADE');
    }

    /** Get the Connection header. */
    public static function getConnection(): string
    {
        return self::getHeader('HTTP_CONNECTION');
    }

    /** Check whether a request header exists. */
    public static function hasHeader(string $key): bool
    {
        return isset($_SERVER[$key]) && is_string($_SERVER[$key]) && $_SERVER[$key] !== '';
    }

    /** Read and sanitize a request header. */
    private static function getHeader(string $key): string
    {
        if (!self::hasHeader($key)) {
            return '';
        }

        // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotValidated -- Header existence and type are checked by hasHeader().
        return sanitize_text_field(wp_unslash($_SERVER[$key]));
    }

    /** Read a raw request header. */
    private static function getRawHeader(string $key): string
    {
        if (!self::hasHeader($key)) {
            return '';
        }

        // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotValidated, WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- Header existence and type are checked by hasHeader(); raw values are intentionally preserved for downstream parsing.
        return wp_unslash($_SERVER[$key]);
    }
}
