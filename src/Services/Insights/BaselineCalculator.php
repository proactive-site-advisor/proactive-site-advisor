<?php

namespace ProactiveSiteAdvisor\Services\Insights;

use DateTimeImmutable;
use ProactiveSiteAdvisor\DataProviders\DailyStatsDataProvider;
use ProactiveSiteAdvisor\Services\Insights\Config\MetricConfig;
use ProactiveSiteAdvisor\Utils\DateTimeUtils;
use ProactiveSiteAdvisor\Config\PluginMeta;
use ProactiveSiteAdvisor\Utils\OptionUtils;

if (!defined('ABSPATH')) {
    exit;
}

/**
 * Computes the statistical baseline used by alert analyzers.
 *
 * Uses seven consecutive calendar days with robust statistics.
 *
 * @package ProactiveSiteAdvisor\Services\Insights
 * @since   1.0.0
 */
class BaselineCalculator
{
    /** Number of completed calendar days used for the baseline. */
    private const BASELINE_DAYS = 7;

    /** Fetches daily stats from DB. */
    private DailyStatsDataProvider $dailyStatsDataProvider;

    /** Constructor. */
    public function __construct()
    {
        $this->dailyStatsDataProvider = new DailyStatsDataProvider();
    }

    /** Calculates baseline statistics for the seven days before the target date. */
    public function calculate(string $targetDate): array
    {
        $target = DateTimeImmutable::createFromFormat(
            '!Y-m-d',
            $targetDate,
            DateTimeUtils::getTimezone()
        );

        $dateErrors = DateTimeImmutable::getLastErrors();

        if (
            !$target ||
            (
                $dateErrors !== false &&
                (
                    $dateErrors['warning_count'] > 0 ||
                    $dateErrors['error_count'] > 0
                )
            ) ||
            $target->format('Y-m-d') !== $targetDate
        ) {
            return $this->invalidBaseline('invalid_target_date');
        }

        $startDate = $target->modify('-' . self::BASELINE_DAYS . ' days');
        $startYmd  = $startDate->format('Y-m-d');

        $activationAt = OptionUtils::getMeta(PluginMeta::ACTIVATED_AT);

        if (
            $activationAt !== null &&
            $activationAt !== false &&
            $activationAt !== ''
        ) {
            if (!is_numeric($activationAt) || (int)$activationAt <= 0) {
                return $this->invalidBaseline('invalid_activation_marker');
            }

            $activationDate = DateTimeUtils::format(
                (int)$activationAt,
                DateTimeUtils::FORMAT_DATE
            );

            if (
                $activationDate === false ||
                $activationDate >= $startYmd
            ) {
                return $this->invalidBaseline('insufficient_active_history');
            }
        }

        $rows = $this->dailyStatsDataProvider->getDailyStatsForDateRange(
            $startYmd,
            $targetDate
        );

        if ($rows === null) {
            return $this->invalidBaseline('database_error');
        }

        $rowsByDate = [];

        foreach ($rows as $row) {
            $date = $row['stats_date'] ?? null;

            if (
                !is_string($date) ||
                $date === '' ||
                isset($rowsByDate[$date])
            ) {
                return $this->invalidBaseline('invalid_daily_record');
            }

            $rowsByDate[$date] = $row;
        }

        if (count($rowsByDate) !== self::BASELINE_DAYS) {
            return $this->invalidBaseline('incomplete_window');
        }

        $normalizedRows = [];

        for ($i = 0; $i < self::BASELINE_DAYS; $i++) {
            $expectedDate = $startDate
                ->modify('+' . $i . ' days')
                ->format('Y-m-d');

            if (!isset($rowsByDate[$expectedDate])) {
                return $this->invalidBaseline('missing_calendar_day');
            }

            $row = $rowsByDate[$expectedDate];

            $normalizedRow = [
                'stats_date' => $expectedDate,
            ];

            foreach (
                ['pageviews', 'errors_404', 'bot_pageviews'] as $column
            ) {
                $value = $this->normalizeCount($row[$column] ?? null);

                if ($value === null) {
                    return $this->invalidBaseline('invalid_daily_count');
                }

                $normalizedRow[$column] = $value;
            }

            $normalizedRows[] = $normalizedRow;
        }

        return [
            'valid'         => true,
            'reason'        => null,
            'count'         => self::BASELINE_DAYS,
            'pageviews'     => $this->computeStats($normalizedRows, 'pageviews'),
            'errors_404'    => $this->computeStats($normalizedRows, 'errors_404'),
            'bot_pageviews' => $this->computeStats($normalizedRows, 'bot_pageviews'),
        ];
    }

    /** Validate and normalize a non-negative integer counter. */
    private function normalizeCount($value): ?int
    {
        if (!is_numeric($value)) {
            return null;
        }

        $number = (float)$value;

        if (
            $number < 0 ||
            !is_finite($number) ||
            floor($number) !== $number
        ) {
            return null;
        }

        return (int)$number;
    }

    /** Compute statistics for a single metric column. */
    private function computeStats(array $rows, string $column): array
    {
        $values = [];
        $sum    = 0;

        foreach ($rows as $row) {
            $value    = (float)$row[$column];
            $values[] = $value;
            $sum      += $value;
        }

        $count  = count($values);
        $avg    = $count > 0 ? $sum / $count : 0.0;
        $median = $this->median($values);

        $deviations = [];

        foreach ($values as $value) {
            $deviations[] = abs($value - $median);
        }

        $mad = $this->median($deviations);

        $smad  = 1.4826 * $mad;
        $spois = ($median < 20) ? sqrt(max($median, 0.5)) : 0.0;
        $srel  = max(MetricConfig::minRel() * $median, 1.0);
        $s     = max($smad, $spois, $srel, 1.0);

        return [
            'avg'    => $avg,
            'median' => $median,
            'mad'    => $mad,
            'smad'   => $smad,
            'spois'  => $spois,
            'srel'   => $srel,
            's'      => $s,
        ];
    }

    /** Compute median of an array of floats. */
    private function median(array $values): float
    {
        $count = count($values);

        if ($count === 0) {
            return 0.0;
        }

        sort($values);

        $mid = intdiv($count, 2);

        if ($count % 2 === 1) {
            return (float)$values[$mid];
        }

        return ((float)$values[$mid - 1] + (float)$values[$mid]) / 2;
    }

    /** Return an invalid baseline result without usable statistics. */
    private function invalidBaseline(string $reason): array
    {
        return [
            'valid'         => false,
            'reason'        => $reason,
            'count'         => 0,
            'pageviews'     => $this->emptyStats(),
            'errors_404'    => $this->emptyStats(),
            'bot_pageviews' => $this->emptyStats(),
        ];
    }

    /** Empty stats structure for the invalid baseline case. */
    private function emptyStats(): array
    {
        return [
            'avg'    => 0.0,
            'median' => 0.0,
            'mad'    => 0.0,
            'smad'   => 0.0,
            'spois'  => 0.0,
            'srel'   => 1.0,
            's'      => 1.0,
        ];
    }
}