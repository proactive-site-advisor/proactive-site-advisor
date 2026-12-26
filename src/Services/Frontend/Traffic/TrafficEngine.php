<?php

namespace ProactiveSiteAdvisor\Services\Frontend\Traffic;

use ProactiveSiteAdvisor\Services\Frontend\Traffic\Config\SignalConfig;
use ProactiveSiteAdvisor\Services\Frontend\Traffic\Contracts\BotSignalInterface;
use ProactiveSiteAdvisor\Services\Frontend\Traffic\Contracts\ScoreSignalInterface;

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
    private const MINIMUM_SUSPICION_SCORE  = 2;
    private const MINIMUM_NAVIGATION_SCORE = 2;

    /** Runtime cache for bot detection. */
    private static array $cache = [];

    /** Cache key for bot detection. */
    private const BOT = 'is_bot';

    /** Classify server-side request evidence. */
    public static function classify(): string
    {
        if (array_key_exists(self::BOT, self::$cache)) {
            return self::$cache[self::BOT]
                ? self::CLASS_BOT
                : self::CLASS_UNVERIFIED;
        }

        self::$cache[self::BOT] = self::hasBotOrScoreThreshold(
            SignalConfig::getBotSignals(),
            SignalConfig::getScoreSignals()
        );

        return self::$cache[self::BOT]
            ? self::CLASS_BOT
            : self::CLASS_UNVERIFIED;
    }

    /** Classify a validated navigation report. */
    public static function classifyNavigation(bool $correlated): string
    {
        $signals = SignalConfig::getNavigationSignals();

        $botSignals = isset($signals['bot']) && is_array($signals['bot'])
            ? $signals['bot']
            : [];

        $scoreSignals = isset($signals['score']) && is_array($signals['score'])
            ? $signals['score']
            : [];

        if (self::hasDirectBotSignal($botSignals)) {
            return self::CLASS_BOT;
        }

        if (!$correlated) {
            return self::CLASS_UNVERIFIED;
        }

        return self::hasScoreThreshold(
            $scoreSignals
        )
            ? self::CLASS_BOT
            : self::CLASS_UNVERIFIED;
    }

    /** Checks whether any configured bot signal detects a bot. */
    private static function hasDirectBotSignal(array $signals): bool
    {
        foreach (array_unique($signals) as $signalClass) {
            if (
                !is_string($signalClass) ||
                !is_a($signalClass, BotSignalInterface::class, true)
            ) {
                continue;
            }

            $signal = new $signalClass();

            if ($signal->isBot()) {
                return true;
            }
        }

        return false;
    }

    /** Evaluates bot signals and the combined suspicion score. */
    private static function hasBotOrScoreThreshold(
        array $botSignals,
        array $scoreSignals
    ): bool
    {
        $botSignals = array_values(array_unique(array_filter(
            $botSignals,
            'is_string'
        )));

        $scoreSignals = array_values(array_unique(array_filter(
            $scoreSignals,
            'is_string'
        )));

        $botLookup   = array_fill_keys($botSignals, true);
        $scoreLookup = array_fill_keys($scoreSignals, true);

        $signals = array_unique(array_merge(
            $botSignals,
            $scoreSignals
        ));

        $totalScore = 0;

        foreach ($signals as $signalClass) {
            $isBotSignal = isset($botLookup[$signalClass])
                && is_a($signalClass, BotSignalInterface::class, true);

            $isScoreSignal = isset($scoreLookup[$signalClass])
                && is_a($signalClass, ScoreSignalInterface::class, true);

            if (!$isBotSignal && !$isScoreSignal) {
                continue;
            }

            $signal = new $signalClass();

            if ($isBotSignal && $signal->isBot()) {
                return true;
            }

            if ($isScoreSignal) {
                $totalScore += $signal->getScore();
            }
        }

        return $totalScore >= self::MINIMUM_SUSPICION_SCORE;
    }

    /** Checks whether the combined score reaches the threshold. */
    private static function hasScoreThreshold(
        array $signals
    ): bool
    {
        $totalScore = 0;

        foreach (array_unique($signals) as $signalClass) {
            if (
                !is_string($signalClass) ||
                !is_a($signalClass, ScoreSignalInterface::class, true)
            ) {
                continue;
            }

            $signal     = new $signalClass();
            $totalScore += $signal->getScore();
        }

        return $totalScore >= self::MINIMUM_NAVIGATION_SCORE;
    }
}
