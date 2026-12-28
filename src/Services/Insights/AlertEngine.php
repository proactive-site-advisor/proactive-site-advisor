<?php

namespace ProactiveSiteAdvisor\Services\Insights;

use ProactiveSiteAdvisor\DataProviders\DailyStatsDataProvider;
use ProactiveSiteAdvisor\Models\Alert;
use ProactiveSiteAdvisor\Services\Insights\Config\AlertGeneratorConfig;
use ProactiveSiteAdvisor\Services\Insights\Contracts\AlertGeneratorInterface;

if (!defined('ABSPATH')) {
    exit;
}

/**
 * Generates all anomaly alerts for a given day.
 *
 * @package ProactiveSiteAdvisor\Services\Insights
 * @since   1.0.0
 */
class AlertEngine
{
    /** Provides daily stats from DB. */
    private DailyStatsDataProvider $dailyStatsDataProvider;

    /** Calculates baseline statistics. */
    private BaselineCalculator $baselineCalculator;

    /** Constructor. */
    public function __construct()
    {
        $this->dailyStatsDataProvider = new DailyStatsDataProvider();
        $this->baselineCalculator     = new BaselineCalculator();
    }

    /** Generates alerts for a specific date (YYYY-MM-DD). */
    public function generateForDay(string $date): void
    {
        $baseline = $this->baselineCalculator->calculate($date);

        if (
            empty($baseline['valid']) ||
            (int)$baseline['count'] !== 7
        ) {
            return;
        }

        $row = $this->dailyStatsDataProvider->getDailyStatsByDate($date);

        if (!$this->hasValidDailyCounters($row)) {
            return;
        }

        $top404 = !empty($row['top_404_json'])
            ? json_decode($row['top_404_json'], true)
            : [];

        $topBots = !empty($row['top_bots_json'])
            ? json_decode($row['top_bots_json'], true)
            : [];

        $context = [
            'count'      => (int)$baseline['count'],
            'todayPv'    => (int)$row['pageviews'],
            'today404'   => (int)$row['errors_404'],
            'todayBotPv' => (int)$row['bot_pageviews'],
            'baseline'   => [
                'pageviews'     => $baseline['pageviews'],
                'errors_404'    => $baseline['errors_404'],
                'bot_pageviews' => $baseline['bot_pageviews'],
            ],
            'top404'     => is_array($top404) ? $top404 : [],
            'topBots'    => is_array($topBots) ? $topBots : [],
        ];

        $generators = AlertGeneratorConfig::getGenerators();

        foreach ($generators as $generatorClass) {
            /** @var AlertGeneratorInterface $generator */
            $generator = new $generatorClass();

            if (!$generator->isEligible($context)) {
                continue;
            }

            $result = $generator->generate($date, $context);

            if ($result === null) {
                continue;
            }

            Alert::createIfNotExists(
                $date,
                $result['type'],
                $result['severity'],
                wp_json_encode($result['meta'])
            );
        }
    }

    /** Validate all daily metric counters before alert generation. */
    private function hasValidDailyCounters(array $row): bool
    {
        foreach (['pageviews', 'errors_404', 'bot_pageviews'] as $column) {
            if (!isset($row[$column]) || !is_numeric($row[$column])) {
                return false;
            }

            $value = (float)$row[$column];

            if (
                $value < 0 ||
                !is_finite($value) ||
                floor($value) !== $value
            ) {
                return false;
            }
        }

        return true;
    }
}
