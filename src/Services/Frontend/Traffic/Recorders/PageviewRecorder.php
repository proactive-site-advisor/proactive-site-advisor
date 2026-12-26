<?php

namespace ProactiveSiteAdvisor\Services\Frontend\Traffic\Recorders;

use ProactiveSiteAdvisor\Models\DailyFingerprint;
use ProactiveSiteAdvisor\Models\DailyStats;
use ProactiveSiteAdvisor\Services\Frontend\Traffic\Signals\BotAgentSignal;

if (!defined('ABSPATH')) {
    exit;
}

/**
 * Records pageviews after navigation classification.
 *
 * @package ProactiveSiteAdvisor\Services\Frontend\Traffic\Recorders
 * @since   1.0.0
 */
class PageviewRecorder
{
    /** Maximum number of bot names to track. */
    private const MAX_BOT_NAMES = 30;

    /** Record a verified human pageview. */
    public function recordHuman(string $fingerprint, string $today): bool
    {
        if (
            !preg_match('/^[a-f0-9]{32}$/', $fingerprint) ||
            !DailyFingerprint::incrementHumanCount($fingerprint, $today)
        ) {
            return false;
        }

        DailyStats::incrementAtomic($today, 'pageviews', 1);

        return true;
    }

    /** Record a bot pageview and transfer previous human counts if necessary. */
    public function recordBot(string $fingerprint, string $today): void
    {
        if (!preg_match('/^[a-f0-9]{32}$/', $fingerprint)) {
            return;
        }

        $humanPageviewsToTransfer = DailyFingerprint::markAsBot(
            $fingerprint,
            $today
        );

        DailyStats::transferPageviewsToBot(
            $today,
            $humanPageviewsToTransfer
        );

        DailyStats::incrementAtomic($today, 'bot_pageviews', 1);

        $this->trackBotName($today);
    }

    /** Track the detected bot name for today's statistics. */
    private function trackBotName(string $today): void
    {
        $botName = BotAgentSignal::getBotName() ?: 'unknown';
        $botName = strtolower($botName);

        DailyStats::updateJsonMap(
            $today,
            'top_bots_json',
            [$botName => 1],
            self::MAX_BOT_NAMES
        );
    }
}