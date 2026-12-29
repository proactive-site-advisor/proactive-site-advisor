<?php

namespace ProactiveSiteAdvisor\Services\Frontend\Traffic;

use ProactiveSiteAdvisor\Services\Frontend\Traffic\Config\SignalConfig;
use ProactiveSiteAdvisor\Services\Frontend\Traffic\Contracts\BotSignalInterface;
use ProactiveSiteAdvisor\Services\Frontend\Traffic\Contracts\ScoreSignalInterface;
use ReflectionClass;
use ReflectionException;
use ReflectionNamedType;

if (!defined('ABSPATH')) {
    exit;
}

/**
 * Detects and classifies traffic as human, bot, or suspicious.
 *
 * @package ProactiveSiteAdvisor\Services\Frontend\Traffic
 * @since   1.0.0
 */
class TrafficEngine
{
    /** Traffic classification states. */
    public const CLASS_HUMAN      = 'human';
    public const CLASS_BOT        = 'bot';
    public const CLASS_UNVERIFIED = 'unverified';

    /** Minimum suspicion score thresholds. */
    private const MINIMUM_SUSPICION_SCORE     = 4;
    private const DEFAULT_SUSPICION_THRESHOLD = 4;
    private const MINIMUM_NAVIGATION_SCORE    = 2;

    /** Runtime cache for classification results. */
    private static array $cache = [];

    /** Classify server-side request evidence. */
    public static function classify(): string
    {
        if (array_key_exists('php_classification', self::$cache)) {
            return self::$cache['php_classification'];
        }

        $isBot = self::hasBotOrScoreThreshold(SignalConfig::getBotSignals(), SignalConfig::getScoreSignals());

        return self::$cache['php_classification'] = $isBot ? self::CLASS_BOT : self::CLASS_UNVERIFIED;
    }

    /** Classify a validated navigation report. */
    public static function classifyNavigation(bool $correlated, bool $hasValidIp, array $clientEnvironment = []): string
    {
        $signals             = SignalConfig::getNavigationSignals();
        $botSignals          = isset($signals['bot']) && is_array($signals['bot']) ? $signals['bot'] : [];
        $verificationSignals = isset($signals['verification']) && is_array($signals['verification']) ? $signals['verification'] : [];
        $scoreSignals        = isset($signals['score']) && is_array($signals['score']) ? $signals['score'] : [];

        if (self::hasDirectBotSignal($botSignals, $clientEnvironment)) {
            return self::CLASS_BOT;
        }

        if (self::hasDirectBotSignal($verificationSignals, $clientEnvironment)) {
            return self::CLASS_UNVERIFIED;
        }

        if (!$hasValidIp) {
            return self::CLASS_UNVERIFIED;
        }

        $hasSuspiciousScore = self::hasScoreThreshold($scoreSignals, $clientEnvironment);

        if ($correlated) {
            return $hasSuspiciousScore ? self::CLASS_BOT : self::CLASS_UNVERIFIED;
        }

        return $hasSuspiciousScore ? self::CLASS_UNVERIFIED : self::CLASS_HUMAN;
    }

    /** Checks whether any configured bot signal detects a bot. */
    private static function hasDirectBotSignal(array $signals, array $clientEnvironment = []): bool
    {
        $instances = [];

        foreach (array_unique($signals) as $signalClass) {
            if (!is_string($signalClass) || !is_a($signalClass, BotSignalInterface::class, true)) {
                continue;
            }

            if (!isset($instances[$signalClass])) {
                $instances[$signalClass] = self::createNavigationSignal(
                    $signalClass,
                    $clientEnvironment
                );
            }

            if ($instances[$signalClass]->isBot()) {
                return true;
            }
        }

        return false;
    }

    /** Evaluates PHP bot signals and the combined suspicion score. */
    private static function hasBotOrScoreThreshold(array $botSignals, array $scoreSignals): bool
    {
        $instances    = [];
        $botClasses   = [];
        $scoreClasses = [];

        foreach ($botSignals as $signalClass) {
            if (is_string($signalClass) && is_a($signalClass, BotSignalInterface::class, true)) {
                $botClasses[$signalClass] = true;
            }
        }

        foreach ($scoreSignals as $signalClass) {
            if (is_string($signalClass) && is_a($signalClass, ScoreSignalInterface::class, true)) {
                $scoreClasses[$signalClass] = true;
            }
        }

        foreach (array_keys($botClasses) as $signalClass) {
            $instances[$signalClass] = new $signalClass();

            if ($instances[$signalClass]->isBot()) {
                return true;
            }
        }

        $totalScore = 0;

        foreach (array_keys($scoreClasses) as $signalClass) {
            if (!isset($instances[$signalClass])) {
                $instances[$signalClass] = new $signalClass();
            }

            $totalScore += $instances[$signalClass]->getScore();
        }

        /** Filters the suspicion score threshold. */
        $threshold = (int)apply_filters('proactive_site_advisor_suspicion_threshold', self::DEFAULT_SUSPICION_THRESHOLD);

        $threshold = max(self::MINIMUM_SUSPICION_SCORE, $threshold);

        return $totalScore >= $threshold;
    }

    /** Checks whether the combined navigation score reaches its threshold. */
    private static function hasScoreThreshold(array $signals, array $clientEnvironment = []): bool
    {
        $totalScore = 0;
        $instances  = [];

        foreach (array_unique($signals) as $signalClass) {
            if (!is_string($signalClass) || !is_a($signalClass, ScoreSignalInterface::class, true)) {
                continue;
            }

            if (!isset($instances[$signalClass])) {
                $instances[$signalClass] = self::createNavigationSignal(
                    $signalClass,
                    $clientEnvironment
                );
            }

            $totalScore += $instances[$signalClass]->getScore();
        }

        return $totalScore >= self::MINIMUM_NAVIGATION_SCORE;
    }

    /** Create a navigation signal with its optional array context. */
    private static function createNavigationSignal(string $signalClass, array $clientEnvironment): object
    {
        try {
            $reflection  = new ReflectionClass($signalClass);
            $constructor = $reflection->getConstructor();

            if ($constructor !== null) {
                $parameters = $constructor->getParameters();
                $type       = isset($parameters[0]) ? $parameters[0]->getType() : null;

                if ($type instanceof ReflectionNamedType && $type->getName() === 'array') {
                    return $reflection->newInstance($clientEnvironment);
                }
            }

            return $reflection->newInstance();
        } catch (ReflectionException $exception) {
            return new \stdClass();
        }
    }
}
