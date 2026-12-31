<?php

namespace ProactiveSiteAdvisor\Services\Frontend\Traffic;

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
    /** Navigation classification states. */
    public const HUMAN      = TrafficEngine::CLASS_HUMAN;
    public const BOT        = TrafficEngine::CLASS_BOT;
    public const UNVERIFIED = TrafficEngine::CLASS_UNVERIFIED;

    /** Classify a validated navigation report. */
    public function classify(bool $correlated, bool $hasValidIp, array $clientEnvironment = []): string
    {
        return TrafficEngine::classifyNavigation($correlated, $hasValidIp, $clientEnvironment);
    }
}