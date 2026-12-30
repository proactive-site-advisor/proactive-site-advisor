<?php

namespace ProactiveSiteAdvisor\Services\Frontend\Traffic\Recorders;

use ProactiveSiteAdvisor\Database\QueryRunner;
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
        if (!preg_match('/^[a-f0-9]{32}$/', $fingerprint)) {
            return false;
        }

        if (QueryRunner::query('START TRANSACTION') === false) {
            return false;
        }

        if (!DailyFingerprint::incrementHumanCount($fingerprint, $today)) {
            QueryRunner::query('ROLLBACK');
            return false;
        }

        if (!DailyStats::incrementAtomic($today, 'pageviews', 1)) {
            QueryRunner::query('ROLLBACK');
            return false;
        }

        if (QueryRunner::query('COMMIT') === false) {
            QueryRunner::query('ROLLBACK');
            return false;
        }

        return true;
    }

    /** Record a bot pageview and transfer previous human counts if necessary. */
    public function recordBot(
        string $fingerprint,
        string $today,
        string $clientUserAgent = ''
    ): void
    {
        if (!preg_match('/^[a-f0-9]{32}$/', $fingerprint)) {
            return;
        }

        if (QueryRunner::query('START TRANSACTION') === false) {
            return;
        }

        $humanPageviewsToTransfer = DailyFingerprint::markAsBotInTransaction(
            $fingerprint,
            $today
        );

        if ($humanPageviewsToTransfer === null) {
            QueryRunner::query('ROLLBACK');
            return;
        }

        if (!DailyStats::transferPageviewsToBot($today, $humanPageviewsToTransfer)) {
            QueryRunner::query('ROLLBACK');
            return;
        }

        if (!DailyStats::incrementAtomic($today, 'bot_pageviews', 1)) {
            QueryRunner::query('ROLLBACK');
            return;
        }

        if (QueryRunner::query('COMMIT') === false) {
            QueryRunner::query('ROLLBACK');
            return;
        }

        $this->trackBotName($today, $clientUserAgent);
    }

    /** Track the detected bot name for today's statistics. */
    private function trackBotName(string $today, string $clientUserAgent = ''): void
    {
        $botName = BotAgentSignal::getBotName($clientUserAgent) ?: 'unknown';
        $botName = strtolower($botName);

        DailyStats::updateJsonMap(
            $today,
            'top_bots_json',
            [$botName => 1],
            self::MAX_BOT_NAMES
        );
    }
}
