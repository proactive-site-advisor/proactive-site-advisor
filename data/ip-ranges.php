<?php
/**
 * IP ranges for trusted reverse proxies and datacenter detection.
 *
 * Sources:
 * Cloudflare: https://www.cloudflare.com/ips/
 * AWS: https://ip-ranges.amazonaws.com/ip-ranges.json
 * Google Cloud: https://www.gstatic.com/ipranges/cloud.json
 *
 * Last reviewed: 2026-12-20
 *
 * Datacenter ranges are a curated subset of provider-published prefixes.
 * They are not intended to represent complete provider infrastructure.
 *
 * @package ProactiveSiteAdvisor\data
 * @since   1.2.9
 */

return [
    /*
     * Trusted reverse proxies.
     *
     * These ranges establish trust in forwarded client IP headers.
     * They must never be treated as visitor datacenter ranges.
     */
    'trusted_proxies' => [

        'cloudflare' => [
            'ipv4' => [
                '103.21.244.0/22',
                '103.22.200.0/22',
                '103.31.4.0/22',
                '104.16.0.0/13',
                '104.24.0.0/14',
                '108.162.192.0/18',
                '131.0.72.0/22',
                '141.101.64.0/18',
                '162.158.0.0/15',
                '172.64.0.0/13',
                '173.245.48.0/20',
                '188.114.96.0/20',
                '190.93.240.0/20',
                '197.234.240.0/22',
                '198.41.128.0/17',
            ],

            'ipv6' => [
                '2400:cb00::/32',
                '2606:4700::/32',
                '2803:f800::/32',
                '2405:b500::/32',
                '2405:8100::/32',
                '2a06:98c0::/29',
                '2c0f:f248::/32',
            ],
        ],
    ],

    /*
     * Datacenter networks.
     *
     * Used only for suspicion scoring.
     * They do not independently classify requests as bots.
     */
    'datacenters'     => [

        /*
         * Amazon Web Services.
         *
         * Selected provider-published prefixes.
         */
        'aws'          => [
            'ipv4' => [
                '35.181.0.0/16',
                '54.80.0.0/13',
            ],

            'ipv6' => [
                '2001:3fc5:8800::/40',
                '2600:1f19:2000::/36',
                '2606:f40:d000::/39',
            ],
        ],

        /*
         * Google Cloud Platform.
         *
         * Selected European regional prefixes.
         */
        'google_cloud' => [
            'ipv4' => [
                '34.14.0.0/17',
                '34.22.128.0/17',
                '34.38.0.0/16',
                '34.40.0.0/17',
                '34.89.128.0/17',
                '34.107.0.0/17',
                '34.118.244.0/22',
                '34.124.48.0/23',
                '34.141.0.0/17',
                '35.187.0.0/17',
                '35.198.64.0/18',
                '35.207.64.0/18',
                '35.234.64.0/18',
                '35.246.128.0/17',
                '104.155.0.0/17',
                '130.211.48.0/20',
            ],

            'ipv6' => [
                '2600:1900:40d0::/44',
                '2600:1902:150::/44',
                '2600:1900:4010::/44',
                '2600:1902:110::/44',
            ],
        ],
    ],
];
