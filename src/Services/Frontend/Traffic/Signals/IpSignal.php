<?php

namespace ProactiveSiteAdvisor\Services\Frontend\Traffic\Signals;

use ProactiveSiteAdvisor\Services\Frontend\Traffic\Contracts\ScoreSignalInterface;
use ProactiveSiteAdvisor\Services\Frontend\Traffic\Helpers\ClientIpResolver;
use ProactiveSiteAdvisor\Services\Frontend\Traffic\Helpers\DataLoader;
use ProactiveSiteAdvisor\Services\Frontend\Traffic\Helpers\IpAddressHelper;

if (!defined('ABSPATH')) {
    exit;
}

/**
 * Assigns suspicion scores based on client IP address analysis.
 *
 * @package ProactiveSiteAdvisor\Services\Frontend\Traffic\Signals
 * @since   1.0.0
 */
class IpSignal implements ScoreSignalInterface
{
    /** Score assigned when the request originates from a known datacenter range. */
    private const SCORE_DATACENTER_IP = 2;

    /** Cached datacenter IP ranges. */
    private static ?array $datacenterRanges = null;

    /** {@inheritDoc} */
    public function getScore(): int
    {
        $ip = ClientIpResolver::getClientIp();

        if (!IpAddressHelper::isPublic($ip)) {
            return 0;
        }

        return $this->isDatacenterIp($ip) ? self::SCORE_DATACENTER_IP : 0;
    }

    /** Check whether an IP address belongs to a datacenter range. */
    private function isDatacenterIp(string $ip): bool
    {
        foreach ($this->getDatacenterRanges() as $range) {
            if (IpAddressHelper::isInRange($ip, $range)) {
                return true;
            }
        }

        return false;
    }

    /** Get the configured datacenter IP ranges. */
    private function getDatacenterRanges(): array
    {
        if (self::$datacenterRanges !== null) {
            return self::$datacenterRanges;
        }

        $defaultRanges = DataLoader::loadDatacenterIpRanges();

        /**
         * Filters datacenter IP ranges.
         *
         * @param string[] $ranges List of CIDR ranges.
         * @since  1.0.0
         */
        $ranges = apply_filters(
            'proactive_site_advisor_datacenter_ip_ranges',
            $defaultRanges
        );

        if (!is_array($ranges)) {
            $ranges = $defaultRanges;
        }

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

        self::$datacenterRanges = array_values(array_unique($normalizedRanges));

        return self::$datacenterRanges;
    }
}
