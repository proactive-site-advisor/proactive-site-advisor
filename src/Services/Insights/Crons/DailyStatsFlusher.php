<?php

namespace ProactiveSiteAdvisor\Services\Insights\Crons;

use ProactiveSiteAdvisor\Abstracts\AbstractSingleton;
use ProactiveSiteAdvisor\Cache\CacheKeys;
use ProactiveSiteAdvisor\Cache\CacheManager;
use ProactiveSiteAdvisor\Config\PluginMeta;
use ProactiveSiteAdvisor\Models\DailyStats;
use ProactiveSiteAdvisor\Services\Insights\DailyInsightsHandler;
use ProactiveSiteAdvisor\Utils\DateTimeUtils;
use ProactiveSiteAdvisor\Utils\OptionUtils;

if (!defined('ABSPATH')) {
    exit;
}

/**
 * Executes the daily statistics routine.
 *
 * @package ProactiveSiteAdvisor\Services\Insights\Crons
 * @since   1.0.0
 */
class DailyStatsFlusher extends AbstractSingleton
{
    /** Execute the daily routine. */
    public function run(): void
    {
        $cache = CacheManager::instance();

        $lockKey = CacheKeys::dailyLock();

        if ($cache->get($lockKey)) {
            return;
        }

        $cache->set($lockKey, 1, MINUTE_IN_SECONDS * 5);

        try {
            $now = DateTimeUtils::current();

            $yesterday = $now
                ->modify('-1 day')
                ->setTime(0, 0);

            $yesterdayYmd = $yesterday->format(DateTimeUtils::FORMAT_DATE);

            $startDate = $yesterday;

            $lastDailyRun = OptionUtils::getMeta(
                PluginMeta::LAST_DAILY_RUN,
                0
            );

            if (is_numeric($lastDailyRun) && (int)$lastDailyRun > 0) {
                $lastRunDate = DateTimeUtils::format(
                    (int)$lastDailyRun,
                    DateTimeUtils::FORMAT_DATE
                );

                if ($lastRunDate !== false) {
                    $parsedDate = DateTimeUtils::createLocalDate($lastRunDate);

                    if ($parsedDate !== false) {
                        $startDate = $parsedDate->setTime(0, 0);
                    }
                }
            }

            $minimumStartDate = $yesterday->modify('-7 days');

            if ($startDate < $minimumStartDate) {
                $startDate = $minimumStartDate;
            }

            if ($startDate > $yesterday) {
                $startDate = $yesterday;
            }

            for (
                $date = $startDate;
                $date <= $yesterday;
                $date = $date->modify('+1 day')
            ) {
                $dateYmd = $date->format(DateTimeUtils::FORMAT_DATE);

                if (!DailyStats::ensureDayExists($dateYmd)) {
                    return;
                }
            }

            $dailyInsightsHandler = new DailyInsightsHandler();
            $dailyInsightsHandler->handle($yesterdayYmd);

            OptionUtils::setMeta(
                PluginMeta::LAST_DAILY_RUN,
                DateTimeUtils::timestamp(),
                false
            );
        } finally {
            $cache->delete($lockKey);
        }
    }
}
