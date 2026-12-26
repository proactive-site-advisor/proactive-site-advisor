<?php

namespace ProactiveSiteAdvisor\Services\Frontend\Traffic;

use ProactiveSiteAdvisor\Services\Frontend\Traffic\Signals\BotAgentSignal;
use ProactiveSiteAdvisor\Services\Frontend\Traffic\Signals\BrowserNameSignal;
use ProactiveSiteAdvisor\Services\Frontend\Traffic\Signals\RateSignal;
use ProactiveSiteAdvisor\Services\Frontend\Traffic\Signals\BehavioralSignal;
use ProactiveSiteAdvisor\Services\Frontend\Traffic\Signals\IpSignal;
use ProactiveSiteAdvisor\Services\Frontend\Traffic\Signals\Fingerprint\NavigationBehaviorSignal;

if (!defined('ABSPATH')) {
    exit;
}

/**
 * Classifies validated JavaScript navigation reports.
 *
 * @package ProactiveSiteAdvisor\Services\Frontend\Traffic
 * @since   1.3.0
 */
class NavigationClassifier
{
    public const HUMAN      = 'human';
    public const BOT        = 'bot';
    public const UNVERIFIED = 'unverified';

    /** Classify a validated navigation report using independent evidence. */
    public function classify(bool $correlated): string
    {
        if ((new BotAgentSignal())->isBot()) {
            return self::BOT;
        }

        if ((new BrowserNameSignal())->isBot()) {
            return self::UNVERIFIED;
        }

        if ((new RateSignal())->isBot()) {
            return self::BOT;
        }

        if ((new BehavioralSignal())->isBot()) {
            return self::BOT;
        }

        if (!$correlated) {
            return self::HUMAN;
        }

        $hasComplementaryEvidence = (
            (new NavigationBehaviorSignal())->getScore() >= 2 ||
            (new IpSignal())->getScore() >= 2
        );

        if ($hasComplementaryEvidence) {
            return self::BOT;
        }

        return self::UNVERIFIED;
    }
}