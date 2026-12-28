<?php

namespace ProactiveSiteAdvisor\Services\Insights\Detection;

use ProactiveSiteAdvisor\Services\Insights\Config\MetricConfig;

if (!defined('ABSPATH')) {
    exit;
}

/**
 * Detects anomalies using robust statistics.
 *
 * Combines median/MAD baseline, count-aware noise floor,
 * robust z-score, and a dual statistical + practical decision.
 *
 * @package ProactiveSiteAdvisor\Services\Insights\Detection
 * @since   1.0.0
 */
class RobustAnomalyDetector
{
    /** Continuity correction for count data. */
    private const CONTINUITY_CORRECTION = 0.5;

    /** Analyze a single metric. */
    public function analyze(array $baseline, int $today, array $config): array
    {
        if (!$this->hasValidInputs($baseline, $config)) {
            return $this->noAlertResult(0.0, 0.0, 0.0, 1.0);
        }

        $median = (float)$baseline['median'];
        $s      = (float)$baseline['s'];
        $avg    = (float)$baseline['avg'];

        $delta = $today - $median;

        $direction = $this->resolveDirection($delta, $config['direction']);

        if ($direction === null) {
            return $this->noAlertResult($median, $avg, $delta, $s);
        }

        $z = (abs($delta) - self::CONTINUITY_CORRECTION) / $s;

        if ($z < 0) {
            $z = 0.0;
        }

        $statistical = $this->isStatistical(
            $z,
            (float)$config['alpha'],
            $config['direction']
        );

        $required = $this->computeRequired($median, $config);

        $practical = abs($delta) >= $required;

        $isAlert = $statistical && $practical;

        return [
            'is_alert'    => $isAlert,
            'direction'   => $isAlert ? $direction : null,
            'z'           => $z,
            'threshold'   => $this->getZThreshold(
                (float)$config['alpha'],
                $this->getSidesForDirection($config['direction'])
            ),
            'delta'       => $delta,
            'required'    => $required,
            'statistical' => $statistical,
            'practical'   => $practical,
            'median'      => $median,
            'avg'         => $avg,
            's'           => $s,
        ];
    }

    /** Validate all inputs before statistical calculations. */
    private function hasValidInputs(array $baseline, array $config): bool
    {
        foreach (['median', 'avg', 's'] as $key) {
            if (
                !isset($baseline[$key]) ||
                (float)$baseline[$key] < 0 ||
                !$this->isFiniteNumber($baseline[$key])
            ) {
                return false;
            }
        }

        if ((float)$baseline['s'] <= 0) {
            return false;
        }

        foreach (
            ['alpha', 'min_rel', 'min_abs_manual', 'auto_min_abs_floor'] as $key
        ) {
            if (
                !isset($config[$key]) ||
                (float)$config[$key] < 0 ||
                !$this->isFiniteNumber($config[$key])
            ) {
                return false;
            }
        }

        if (
            !isset($config['auto_tune']) ||
            !is_bool($config['auto_tune'])
        ) {
            return false;
        }

        if (
            (float)$config['alpha'] <= 0 ||
            (float)$config['alpha'] > 0.05
        ) {
            return false;
        }

        if (
            !isset($config['direction']) ||
            !in_array(
                $config['direction'],
                [
                    MetricConfig::DIRECTION_SPIKE,
                    MetricConfig::DIRECTION_DROP,
                    MetricConfig::DIRECTION_TWO_SIDED,
                ],
                true
            )
        ) {
            return false;
        }

        return true;
    }

    /** Check whether a value is a finite numeric value. */
    private function isFiniteNumber($value): bool
    {
        return is_numeric($value) && is_finite((float)$value);
    }

    /** Resolve the direction of the anomaly, or null if it should be ignored. */
    private function resolveDirection(float $delta, string $configured): ?string
    {
        if ($delta === 0.0) {
            return null;
        }

        if ($configured === MetricConfig::DIRECTION_SPIKE) {
            return $delta > 0 ? MetricConfig::DIRECTION_SPIKE : null;
        }

        if ($configured === MetricConfig::DIRECTION_DROP) {
            return $delta < 0 ? MetricConfig::DIRECTION_DROP : null;
        }

        return $delta > 0
            ? MetricConfig::DIRECTION_SPIKE
            : MetricConfig::DIRECTION_DROP;
    }

    /** Check if z-score passes the statistical threshold. */
    private function isStatistical(float $z, float $alpha, string $direction): bool
    {
        $sides = $this->getSidesForDirection($direction);

        return $z > $this->getZThreshold($alpha, $sides);
    }

    /** Get z-threshold from alpha using explicit branching. */
    private function getZThreshold(float $alpha, string $sides): float
    {
        $twoSided = ($sides === 'two');

        if ($alpha <= 0.001) {
            return $twoSided ? 3.290 : 3.090;
        }

        if ($alpha <= 0.01) {
            return $twoSided ? 2.576 : 2.326;
        }

        return $twoSided ? 1.960 : 1.645;
    }

    /** Compute the minimum practical absolute change. */
    private function computeRequired(float $median, array $config): float
    {
        if ($config['auto_tune']) {
            return $this->autoMinAbs(
                $median,
                (float)$config['auto_min_abs_floor']
            );
        }

        return (float)$config['min_abs_manual'];
    }

    /** Auto-tune the absolute threshold using the metric floor and site scale. */
    private function autoMinAbs(float $median, float $floor): float
    {
        $value = round(sqrt(max($median, 0.0)));

        return max($floor, $value);
    }

    /** Return a safe no-alert result. */
    private function noAlertResult(
        float $median,
        float $avg,
        float $delta,
        float $s
    ): array
    {
        return [
            'is_alert'    => false,
            'direction'   => null,
            'z'           => 0.0,
            'threshold'   => 0.0,
            'delta'       => $delta,
            'required'    => 0.0,
            'statistical' => false,
            'practical'   => false,
            'median'      => $median,
            'avg'         => $avg,
            's'           => $s,
        ];
    }

    /** Get 'one' or 'two' for z-threshold lookup. */
    private function getSidesForDirection(string $direction): string
    {
        return $direction === MetricConfig::DIRECTION_TWO_SIDED
            ? 'two'
            : 'one';
    }
}