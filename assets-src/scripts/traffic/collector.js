/**
 * @fileoverview Collects frontend navigation events for traffic analysis.
 * @version 1.3.0
 */

(function (window, document, history, location) {
    'use strict';

    const config = window['psaConfigTraffic'] || {};
    const endpoint = config.endpoint || '';

    if (!endpoint || typeof window.fetch !== 'function') {
        return;
    }

    const NOT_FOUND_CLASS = 'psa-page-404';
    const MAX_RETRIES = 2;
    const RETRY_DELAY = 800;

    let lastPath = '';
    const initialPath = getCurrentPath();

    /**
     * Returns the current pathname and an actual hash-router route.
     */
    function getCurrentPath() {
        let path = location.pathname || '/';
        const hash = location.hash || '';

        if (hash.indexOf('#/') === 0 || hash.indexOf('#!') === 0) {
            path += hash;
        }

        return path;
    }

    /**
     * Generates a UUID for one navigation event.
     */
    function createEventId() {
        const crypto = window.crypto;

        if (crypto && typeof crypto.randomUUID === 'function') {
            return crypto.randomUUID();
        }

        const bytes = new Uint8Array(16);

        if (crypto && typeof crypto.getRandomValues === 'function') {
            crypto.getRandomValues(bytes);
        } else {
            for (let index = 0; index < bytes.length; index++) {
                bytes[index] = Math.floor(Math.random() * 256);
            }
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
        window.fetch(endpoint, {
            method: 'POST',
            credentials: 'same-origin',
            keepalive: true,
            headers: {
                'Content-Type': 'application/json'
            },
            body: JSON.stringify(event)
        }).then(function (response) {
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
            document.body.classList.contains(NOT_FOUND_CLASS)
        );

        const event = {
            event_id: createEventId(),
            previous_path: previousPath,
            path: path,
            is_404: Boolean(isInitial404)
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
     * Reports the initial page navigation.
     */
    reportNavigation(true);

})(window, document, history, location);
