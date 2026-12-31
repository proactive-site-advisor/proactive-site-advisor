/**
 * Frontend Traffic Collector
 *
 * Collects initial page loads and client-side navigation events.
 *
 * @fileoverview Collects frontend navigation events for traffic analysis
 * @version 1.3.0
 */

(function (window, document, history, location) {
    'use strict';

    const config = window['psaConfigTraffic'] || {};
    const endpoint = config['endpoint'] || '';
    const notFoundClass = config['notFoundClass'] || '';

    if (!endpoint || typeof window.fetch !== 'function') {
        return;
    }

    if (window.psaTrafficCollectorLoaded) {
        return;
    }

    window.psaTrafficCollectorLoaded = true;

    const MAX_RETRIES = 2;
    const RETRY_DELAY = 800;
    const MAX_USER_AGENT_LENGTH = 1024;

    let lastPath = '';
    const initialPath = getCurrentPath();

    /**
     * Returns the current pathname and an actual hash-router route.
     */
    function getCurrentPath() {
        let path = location.pathname || '/';
        const hash = location.hash || '';

        if (hash.indexOf('#/') === 0 || hash.indexOf('#!') === 0) {
            const queryIndex = hash.indexOf('?');
            const route = queryIndex === -1
                ? hash
                : hash.substring(0, queryIndex);

            path += route;
        }

        return path;
    }

    /**
     * Collects lightweight browser-environment evidence.
     *
     * These values are untrusted client-side evidence.
     * They must never independently establish that a visitor is human.
     */

    function collectClientEnvironment() {
        const navigator = window.navigator || {};
        const screen = window.screen;

        const userAgent = typeof navigator.userAgent === 'string'
            ? navigator.userAgent.slice(0, MAX_USER_AGENT_LENGTH)
            : '';

        const screenValid = !screen || Boolean(screen.width && screen.height);

        const viewportValid = !(
            !window.outerWidth &&
            !window.outerHeight &&
            (window.innerWidth || window.innerHeight)
        );

        const languagesPresent = !(
            Array.isArray(navigator.languages) &&
            navigator.languages.length === 0
        );

        const automationProperties = [
            '_phantom',
            '__nightmare',
            'callPhantom'
        ];

        const automationDetected = automationProperties.some(function (name) {
            return Boolean(window[name]);
        });

        const webdriverDetected = navigator.webdriver === true;

        return {
            user_agent: userAgent,
            screen_valid: screenValid,
            viewport_valid: viewportValid,
            languages_present: languagesPresent,
            automation_detected: automationDetected,
            webdriver_detected: webdriverDetected
        };
    }

    /**
     * Generates a secure UUID for one navigation event.
     */
    function createEventId() {
        const crypto = window.crypto;

        if (crypto) {
            try {
                if (typeof crypto.randomUUID === 'function') {
                    return crypto.randomUUID();
                }

                if (typeof crypto.getRandomValues === 'function') {
                    const bytes = new Uint8Array(16);

                    crypto.getRandomValues(bytes);

                    bytes[6] = (bytes[6] & 0x0f) | 0x40;
                    bytes[8] = (bytes[8] & 0x3f) | 0x80;

                    let hex = '';

                    for (let index = 0; index < bytes.length; index++) {
                        hex += ('0' + bytes[index].toString(16)).slice(-2);
                    }

                    return [
                        hex.slice(0, 8),
                        hex.slice(8, 12),
                        hex.slice(12, 16),
                        hex.slice(16, 20),
                        hex.slice(20, 32)
                    ].join('-');
                }
            } catch (error) {
                // Fall through to the non-crypto fallback below.
            }
        }

        return createFallbackEventId();
    }

    /**
     * Generates a UUID v4 without Web Crypto (non-secure contexts).
     */
    function createFallbackEventId() {
        const bytes = new Uint8Array(16);

        for (let index = 0; index < 16; index++) {
            bytes[index] = (Math.random() * 256) | 0;
        }

        bytes[6] = (bytes[6] & 0x0f) | 0x40;
        bytes[8] = (bytes[8] & 0x3f) | 0x80;

        let hex = '';

        for (let index = 0; index < bytes.length; index++) {
            hex += ('0' + bytes[index].toString(16)).slice(-2);
        }

        return [
            hex.slice(0, 8),
            hex.slice(8, 12),
            hex.slice(12, 16),
            hex.slice(16, 20),
            hex.slice(20, 32)
        ].join('-');
    }


    /**
     * Sends a navigation event and retries temporary failures.
     */
    function sendWithRetry(event, attempt) {
        let request;

        try {
            request = window.fetch(endpoint, {
                method: 'POST',
                credentials: 'same-origin',
                keepalive: true,
                headers: {
                    'Content-Type': 'application/json'
                },
                body: JSON.stringify(event)
            });
        } catch (error) {
            if (attempt < MAX_RETRIES) {
                scheduleRetry(event, attempt);
            }

            return;
        }

        request.then(function (response) {
            if (
                !response.ok &&
                response.status >= 500 &&
                attempt < MAX_RETRIES
            ) {
                scheduleRetry(event, attempt);
            }
        }).catch(function () {
            if (attempt < MAX_RETRIES) {
                scheduleRetry(event, attempt);
            }
        });
    }

    /**
     * Schedules a retry without changing the original event ID.
     */
    function scheduleRetry(event, attempt) {
        window.setTimeout(function () {
            sendWithRetry(event, attempt + 1);
        }, RETRY_DELAY * (attempt + 1));
    }

    /**
     * Reports one navigation event when the current path changes.
     */
    function reportNavigation(force) {
        const path = getCurrentPath();

        if (!force && path === lastPath) {
            return;
        }

        const previousPath = lastPath;

        lastPath = path;

        const isInitial404 = (
            previousPath === '' &&
            path === initialPath &&
            document.body &&
            notFoundClass !== '' &&
            document.body.classList.contains(notFoundClass)
        );

        const eventId = createEventId();

        if (!eventId) {
            return;
        }

        const event = {
            event_id: eventId,
            previous_path: previousPath,
            path: path,
            is_404: Boolean(isInitial404),
            client_environment: collectClientEnvironment()
        };

        sendWithRetry(event, 0);
    }

    /**
     * Observes History API pushState navigation.
     */
    const originalPushState = history.pushState;

    history.pushState = function () {
        originalPushState.apply(this, arguments);
        reportNavigation(false);
    };

    /**
     * Observes History API replaceState navigation.
     */
    const originalReplaceState = history.replaceState;

    history.replaceState = function () {
        originalReplaceState.apply(this, arguments);
        reportNavigation(false);
    };

    /**
     * Observes browser back and forward navigation.
     */
    window.addEventListener('popstate', function () {
        reportNavigation(false);
    });

    /**
     * Observes hash-based navigation.
     */
    window.addEventListener('hashchange', function () {
        reportNavigation(false);
    });

    /**
     * Records a new navigation when restoring a page from BFCache.
     */
    window.addEventListener('pageshow', function (event) {
        if (event.persisted) {
            reportNavigation(true);
        }
    });

    /**
     * Reports the initial page navigation once the document is parsed,
     * so the 404 body class is available regardless of script placement.
     */
    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', function () {
            reportNavigation(true);
        }, { once: true });
    } else {
        reportNavigation(true);
    }

})(window, document, history, location);
