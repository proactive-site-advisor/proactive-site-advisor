<?php

namespace ProactiveSiteAdvisor\Services\Frontend\Traffic;

use ProactiveSiteAdvisor\Api\RestApiManager;
use ProactiveSiteAdvisor\Components\AssetsComponent;
use ProactiveSiteAdvisor\Config\PrefixConfig;
use ProactiveSiteAdvisor\Services\Frontend\Traffic\Signals\PageviewSignal;
use ProactiveSiteAdvisor\Services\Frontend\Traffic\Helpers\FingerprintGenerator;
use ProactiveSiteAdvisor\Services\Frontend\Traffic\Recorders\PageviewRecorder;
use ProactiveSiteAdvisor\Utils\DateTimeUtils;
use ProactiveSiteAdvisor\Models\NavigationEvent;

if (!defined('ABSPATH')) {
    exit;
}

/**
 * Registers frontend traffic collection components.
 *
 * @package ProactiveSiteAdvisor\Services\Frontend\Traffic
 * @since   1.0.0
 */
class TrafficManager
{
    /** Shared ID for the initial navigation event. */
    private string $initialEventId = '';

    /** Register frontend traffic collection hooks. */
    public function register(): void
    {
        add_filter('proactive_site_advisor_rest_controllers', [$this, 'registerRestControllers']);

        add_action('wp', [$this, 'detectBotTraffic']);
        add_action('wp_enqueue_scripts', [$this, 'enqueueCollector']);
        add_filter('body_class', [$this, 'addNotFoundMarker']);
    }

    /** Add the navigation collector REST controller. */
    public function registerRestControllers(array $controllers): array
    {
        if (!in_array(NavigationCollectorEndpoint::class, $controllers, true)) {
            $controllers[] = NavigationCollectorEndpoint::class;
        }

        return $controllers;
    }

    /** Enqueue the collector only on eligible frontend page requests. */
    public function enqueueCollector(): void
    {
        if (!PageviewSignal::shouldCollect()) {
            return;
        }

        AssetsComponent::registerScript(
            'traffic-collector',
            'js/traffic.min.js',
            [],
            null,
            true
        );

        AssetsComponent::enqueueScript('traffic-collector');

        AssetsComponent::localizeScript(
            'traffic-collector',
            PrefixConfig::CONFIG_OBJECT . 'Traffic',
            [
                'endpoint'       => rest_url(RestApiManager::getNamespace() . '/navigation'),
                'notFoundClass'  => PrefixConfig::css('page-404'),
                'initialEventId' => $this->initialEventId,
            ]
        );
    }

    /** Add a static marker to cached and uncached 404 documents. */
    public function addNotFoundMarker(array $classes): array
    {
        $notFoundClass = PrefixConfig::css('page-404');

        if (is_404() && !in_array($notFoundClass, $classes, true)) {
            $classes[] = $notFoundClass;
        }

        return $classes;
    }

    /** Detect and record bot traffic on the main frontend request. */
    public function detectBotTraffic(): void
    {
        if (!PageviewSignal::shouldCollect()) {
            return;
        }

        $this->initialEventId = wp_generate_uuid4();

        if (TrafficEngine::classify() !== TrafficEngine::CLASS_BOT) {
            return;
        }

        if (NavigationEvent::claim($this->initialEventId) !== true) {
            return;
        }

        (new PageviewRecorder())->recordBot(
            FingerprintGenerator::generate(),
            DateTimeUtils::todayKey()
        );
    }
}