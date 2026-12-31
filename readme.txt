=== Proactive Site Advisor – Privacy‑First Anomaly Alerts ===

Contributors: zheynlab
Tags: anomaly detection, site monitoring, traffic alerts, 404 errors, bot detection
Requires at least: 6.1
Tested up to: 7.2
Requires PHP: 7.4
Stable tag: 1.3.0
License: GPL-2.0-or-later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Get early warnings on traffic drops, 404 surges, and bot spikes with privacy-friendly anomaly detection and actionable insights.

== Description ==

= Your site talks. Don't wait until it screams. =

Not every website problem is obvious. A sudden traffic drop, a growing number of broken links, or unusual bot activity can go unnoticed until it starts affecting your visitors, search visibility, or business.

Proactive Site Advisor helps you spot these changes before they become bigger problems.

Instead of making you constantly check statistics and dashboards, it monitors your site's activity, learns its normal patterns, and alerts you when something unusual happens.

**Know what changed. Understand why it matters. Know what to check next.**

= Why Proactive Site Advisor? =

Most analytics tools help you understand what happened on your website. Proactive Site Advisor focuses on something different: identifying unusual changes that deserve your attention.

It looks for meaningful deviations from your site's normal activity and turns them into clear alerts you can act on.

You don't need to spend time comparing numbers or searching through reports. When an anomaly is detected, Proactive Site Advisor explains the change and provides practical recommendations to help you investigate.

= What Does It Monitor? =

**Human Traffic Changes**

Identify unusual drops or spikes in genuine visitor activity. Find out when your website's traffic moves significantly away from its normal pattern.

**404 Error Surges**

Detect unusual increases in pages that cannot be found. See the most frequently requested broken URLs and get practical suggestions for investigating and fixing them.

**Bot Activity Changes**

Monitor detected bot activity separately from human visits. Identify unusual changes in crawler activity and see which bots are contributing to the change.

= Alerts That Help You Take Action =

An alert should do more than tell you that a number changed.

Proactive Site Advisor provides understandable explanations and useful context to help you decide what to investigate.

Depending on the alert, you can see:

* What changed and how significant the change is.
* How current activity compares with your site's typical behavior.
* Which related activity was detected at the same time.
* Important details such as frequently requested broken URLs or the most active detected bots.
* Practical suggestions for what to check next.

The goal is simple: spend less time interpreting statistics and more time addressing the issues that matter.

= Built for Privacy and Performance =

**Your data stays on your website**

Monitoring data is processed and stored locally in your WordPress database. Proactive Site Advisor does not require an external analytics account or send your monitoring data to a third-party analytics service.

**Privacy-conscious monitoring**

The plugin is designed to minimize the information collected. It does not use tracking cookies or store raw visitor IP addresses as part of its monitoring data.

**Lightweight by design**

Proactive Site Advisor focuses on anomaly detection rather than running a complex analytics dashboard. Its monitoring and analysis are designed to keep resource usage low.

= Simple Setup. Automatic Monitoring. =

Install and activate the plugin — that's it.

Proactive Site Advisor starts collecting data automatically and builds a picture of your site's normal activity. It needs seven complete days to establish its initial baseline. Anomaly detection begins after that baseline is available.

There is no need to configure tracking codes, create external accounts, or connect API keys.

Optional settings let you adjust alert sensitivity and email notifications to suit your needs.

= What's Coming Next? =

Proactive Site Advisor is being developed with a broader goal: helping WordPress site owners understand unusual changes across their websites, not just changes in traffic.

Future releases are planned to expand its capabilities in two directions.

**More Insights and Integrations — Free**

The free version is planned to gain read-only integrations with popular analytics and security plugins, helping Proactive Site Advisor use additional information to provide better context around detected anomalies.

Planned integrations include:

* Analytics: WP Statistics, Burst Statistics, MonsterInsights, and Site Kit by Google.
* Security: Wordfence and Solid Security.

We also plan to introduce WordPress activity tracking. This will help provide additional context when an anomaly is detected by showing relevant changes that happened on the website, such as plugin activations or deactivations, theme changes, and other important WordPress events.

By bringing these events together with anomaly alerts, Proactive Site Advisor aims to make it easier to investigate what may have contributed to an unusual change.

**Advanced Anomaly Detection — Pro**

A future Pro version is planned to introduce more advanced monitoring capabilities, including:

* Slow page detection.
* Server error surge detection.
* Additional advanced anomaly types and monitoring capabilities.

The core plugin will remain free and open source. The Pro version is planned as an optional way to support continued development while offering more advanced capabilities.

These features are planned for future releases and are not included in the current version.

= Who Is Proactive Site Advisor For? =

* **Website owners:** Stay informed about unusual changes without constantly checking statistics.
* **Online stores and businesses:** Notice unexpected changes that may affect visitors and business activity.
* **SEO professionals and content teams:** Identify traffic changes and growing 404 problems that deserve investigation.
* **Agencies and website managers:** Keep an eye on important changes across the websites you manage.
* **Privacy-conscious users:** Monitor website activity without depending on external analytics services.

= Watch a Quick Demo =

See how Proactive Site Advisor turns unusual website activity into clear, actionable alerts.

[Watch the demo](https://youtu.be/m6ZQkGUT8e0)

== Installation ==

1. Upload the plugin files to the `/wp-content/plugins/proactive-site-advisor` directory, or install the plugin directly through the WordPress Plugins screen.
2. Activate Proactive Site Advisor through the **Plugins** menu in WordPress.
3. Open **Site Advisor** from your WordPress admin menu.

That's it. Monitoring starts automatically after activation. No external accounts, API keys, or tracking codes are required.

== Frequently Asked Questions ==

= What does Proactive Site Advisor do? =

It monitors website activity and detects unusual changes in human traffic, 404 errors, and bot activity. When it identifies a meaningful anomaly, it creates an alert with relevant context and practical suggestions.

= Is it an analytics plugin? =

No. Proactive Site Advisor is designed for anomaly detection, not comprehensive visitor analytics. It helps you identify unusual changes that deserve attention rather than providing detailed reports about every visitor.

= Does it replace Google Analytics or other statistics plugins? =

No. It serves a different purpose. You can continue using your preferred analytics tools while Proactive Site Advisor focuses on identifying unusual activity and alerting you when something needs investigation.

= Does the plugin fix problems automatically? =

No. Proactive Site Advisor is an advisor, not an automatic repair tool. It helps you identify potential problems and decide what to investigate while keeping you in control of your website.

= Does it block bots? =

No. It identifies and monitors detected bot activity but does not block bots or modify how incoming requests are handled.

= When will I start receiving alerts? =

Proactive Site Advisor needs seven complete days of monitoring data to establish your site's initial baseline. During this period, it collects information about normal activity. Anomaly detection begins after the baseline is available, so alerts can start from day eight onward.

= How does it determine whether a change is unusual? =

It compares completed-day activity with a baseline built from the previous seven days. Its detection system considers your site's normal activity and the significance of a change, helping avoid alerts for ordinary fluctuations.

= What happens when a 404 alert is generated? =

The alert highlights the three most frequently requested broken URLs, their hit counts, and practical suggestions for investigating the issue.

= What information does a bot alert provide? =

Bot alerts summarize unusual changes in detected bot activity and identify the most active detected crawlers, including their visit counts.

= Can I adjust alert sensitivity? =

Yes. You can choose Low, Normal, or High sensitivity under **Site Advisor → Settings**. Advanced options are also available for users who want to configure manual detection thresholds.

= Does Proactive Site Advisor send my data to external services? =

No external analytics service or third-party account is required. Monitoring data is processed and stored on your own WordPress website.

= Does it use cookies? =

No. Proactive Site Advisor does not use tracking cookies for its monitoring functionality.

= Will it slow down my website? =

Proactive Site Advisor is designed to keep its monitoring lightweight. It uses background processing for analysis and avoids loading a complex analytics interface on the public-facing website.

= Will more monitoring capabilities be added? =

Yes. The development roadmap includes additional read-only integrations, WordPress activity context, and more anomaly detection capabilities. Some advanced monitoring features, such as slow page and server error surge detection, are planned for the future Pro version.

= Is Proactive Site Advisor free? =

Yes. The core plugin is free and will remain free under the GPL-2.0-or-later license. An optional Pro version with advanced capabilities is planned for the future.

== Screenshots ==

1. Main dashboard showing website monitoring information and recent activity.
2. Traffic alert with a summary of the unusual change and recommended actions.
3. 404 alert showing frequently requested broken URLs and suggestions.
4. Bot activity alert showing detected crawlers and unusual activity.
5. Alert settings for choosing which anomaly types to monitor.
6. Daily email digest summarizing detected alerts.

== Changelog ==

= 1.3.0 =
* Improved bot detection with additional browser-environment signals.
* Added detection of automated browsers and headless browsing indicators.
* Improved detection of bots using different User-Agent values across browser and HTTP requests.
* Added navigation behavior analysis to identify suspicious browsing patterns and rapid page requests.
* Improved bot classification using behavioral and cross-IP activity signals.
* Improved accuracy of human traffic measurement by reducing bot contamination.
* Updated the traffic collection system for better compatibility with modern WordPress sites.
* Improved support for single-page navigation and browser history changes.
* Updated the frontend traffic collection script.

= 1.2.9 =
* New: Rfc9421SignatureSignal – detects requests carrying RFC 9421 HTTP Message Signatures.
* New: Accurate client IP resolution behind Cloudflare and reverse proxies.
* Improved: IpSignal now scores datacenter IPs instead of hard-classifying them – fewer false positives for VPN users.
* Fixed: Percent-encoded characters (e.g. UTF-8 slugs) are now preserved in request URI and Referer parsing.

= 1.2.8 =
* Improved: Expanded scanner probe URL patterns to detect more scanner probes.

= 1.2.7 =
* New: ScannerProbeUrlSignal – detects scanner probe URLs on non-404 pages.
* New: scanner-probe-patterns data file with configurable probe patterns.
* Improved: Alert details now show "Typical daily" (median) instead of "7-day average" — the number shown is the same one used to decide whether to alert, so it matches the reported change.
* Improved: Percentage changes are now shown only when they are meaningful for the site's own traffic pattern. On low-traffic metrics, alerts switch to an absolute difference (e.g. "+20 visits") instead of a misleading percentage (e.g. "+1000%").
* Improved: The "Sensitivity" setting now also adjusts the relative noise floor used in detection, so choosing Low / Normal / High has a real effect on high-traffic sites.
* Fixed: Alert details could show inconsistent values (e.g. average 4, today 3, difference +3) because the baseline and the difference were calculated from different statistics. Both now use the same value.

= 1.2.6 =
* New: Adaptive anomaly detection engine based on robust statistics (median + MAD + count-aware noise floor + robust z-score).
* New: Sensitivity setting with three levels — Low, Normal, High — replacing all previous percentage thresholds.
* New: Auto-tune thresholds based on your site's traffic scale. Advanced users can disable it and set manual thresholds per metric.
* New: Configuration is now automatically tuned to the site's actual scale, so alerts work reliably across small and large sites.
* New: Detection is now robust against a single outlier day and against sparse or zero counts.
* Improved: Bot Spike and Bot Drop alerts merged into a single "Bot Traffic Change" toggle in settings.
* Improved: Alert titles now fall back to absolute change counts when no reliable baseline exists (e.g. baseline = 0).
* Improved: Severity (info/warning/critical) is now derived from the statistical strength of the anomaly, not from a percentage threshold.
* Improved: Settings page redesigned — Alerts and Sensitivity are now grouped clearly, and Advanced options are hidden by default.
* Improved: Migration to 1.2.6 automatically converts existing thresholds into the new Sensitivity model.
* Removed: Percentage thresholds (traffic_spike_percent, traffic_drop_percent, 404_spike_percent, bot_spike_percent, bot_drop_percent).
* Removed: min_weekly_avg and min_pageviews_for_alert settings.
* Removed: "Alert Types to Include" section in Notifications — alert visibility is now controlled entirely from the Alerts section.
* Fixed: Baseline window now excludes the evaluated day, ensuring the anomaly is measured against 7 previous days only.

= 1.2.5 =
* New: HeadlessChromeSignal – detects the HeadlessChrome brand in Sec-CH-UA.
* New: FrameworkInternalHeaderSignal – detects internal Next.js middleware headers.

= 1.2.4 =
* Fixed: Traffic spike icons were missing from `warning` and `critical` alerts in email notifications.
* Improved: Added severity-specific traffic spike icons to warning and critical alerts in email notifications.

= 1.2.3 =
* Improved: Alert generators now explicitly sort and limit top items to 3 entries for consistent display
* Improved: AlertEngine context returns empty arrays instead of null for missing top data
* Fix: Top 3 items now correctly selected regardless of recording-time sorting behavior

= 1.2.2 =
* Fixed: Alert metadata now uses the correct metrics for each alert type.

= 1.2.1 =
* Improved: Email notifications now use a dedicated sender name and email address for clearer and more consistent email identification.

= 1.2.0 =
* New: Daily Email Digest – automatic daily email summary after cron run when alerts are detected.
* New: Email content includes total alerts, alert types with percentage changes, recommendations summary, and direct link to alerts dashboard.
* New: Email settings – enable/disable, recipient email (default: admin email), and alert type checkboxes (Traffic, 404, Bot).
* New: Three-level severity for traffic spike alerts – `info`, `warning`, and `critical` (previously only `info`).
* New: Severity now dynamically calculated based on spike intensity relative to user‑defined threshold.

= 1.1.1 =
* New: AcceptEncodingDeflateSignal – dedicated signal for missing `deflate` in browser Accept-Encoding headers.
* New: SecFetchSiteNoneWithRefererSignal – dedicated signal for detecting contradictory Fetch Metadata and Referer headers.
* New: Http2CleartextUpgradeSignal – detects non-browser HTTP/2 cleartext upgrade attempts.
* New: SecFetchUserSignal – detects missing Sec-Fetch-User header on top-level navigations from modern browsers.
* New: Alert patterns – highlights recurring changes over recent days.
* New: Related activity context – shows when multiple anomaly types are detected together.
* New: Centralized alert text definitions into the `alerts.php` configuration file, adding shared alert strings and improving message consistency.
* New: Improved alert explanations with clearer context, severity details, and actionable next steps.

= 1.1.0 =
* New: Admin settings page with Alerts and Thresholds sections
* Improved: Settings validation and sanitization with range limits (5–100%)
* New: BehavioralSignal – detects bots with unnaturally regular request timing
* New: Definitive bot detection for IPs rotating 4+ distinct User-Agents
* Improved: Accurate burst rate detection without timestamp interference
* Removed: Redundant scoring logic from BrowserHeadersSignal
* Bot detection: Separated hard bot signals from suspicion scoring – high‑confidence signals now trigger direct bot classification.
* Firefox support: Extended missing client‑hints detection to modern Firefox browsers.
* Tuning: Improved burst detection sensitivity for 3‑request‑in‑2‑second patterns.
* Performance: Removed redundant per‑request scoring cache.
* New: ClientHintsSignal – dedicated signal for Sec-CH-UA header analysis
* New: AcceptLanguageSignal – dedicated signal for Accept-Language analysis
* New: FetchHeadersSignal – dedicated signal for Sec-Fetch-* header analysis
* New: DistinctUserAgentSignal – dedicated signal for multi-UA detection
* New: MissingHeadersSignal – score for missing common browser headers
* New: BrowserHelper – centralized browser detection utility
* New: ClientHintsHelper – centralized Client Hints analysis utility
* Improved: Cleaner signal architecture with focused, single-responsibility classes
* Improved: Better code maintainability and testability through class decomposition
* Removed: Monolithic FingerprintSignal – split into 5 focused signals
* Code Quality: Refactored signal architecture following SOLID principles
* Code Quality: Centralized browser and client hints logic in dedicated helpers
* Fixed: Opera browser no longer incorrectly flagged as suspicious due to Client Hints version mismatch.
* Fixed: RefererConsistencySignal no longer penalizes cross‑site navigations with missing Referer header.
* Fixed: Baseline calculation now includes the fully completed day (`stats_date <= %s`) instead of excluding it, ensuring accurate 7‑day averages for anomaly detection.
* Fixed: Dashboard no longer displays incomplete current day data – history and averages now only include fully completed days.
* Fixed: Alert severity (`critical`/`warning`) is now dynamically calculated based on user‑defined thresholds, making severity levels consistent with each site’s custom settings.
* Fixed: Empty `top_404_json` or `top_bots_json` values no longer result in malformed alert metadata – now properly handled as empty arrays.
* Fixed: `FOR UPDATE` locking in `markAsBot()` is now wrapped in an explicit transaction, eliminating race conditions under concurrent requests.
* Removed: Deprecated and unused analyzer classes (`TrafficAnalyzer`, `Error404Analyzer`, `BotTrafficAnalyzer`) – their logic is fully covered by the new Generator architecture.

= 1.0.8 =
* New: Atomic rate counter for burst detection without race conditions
* New: Daily fingerprint tracking to retroactively correct bot pageviews
* Improved: Burst detection now reliable under heavy concurrent requests
* Improved: PHP 8.1+ compatibility – fixed pathinfo(null) deprecation
* Improved: Real-time bot traffic correction – human counts no longer inflated
* Database: Added transferPageviewsToBot() for accurate daily corrections
* Retention: Automatic cleanup of expired rate counters and old fingerprints (7‑day window)
* Fix: RateCounter no longer returns 0 after immediate read (burst detection reliability)
* Code quality: Centralized fingerprint generation in HeaderReader
* Performance: All rate counting now atomic and fully self‑contained
* New: Detection of browser version mismatch between User-Agent and Sec-CH-UA headers
* New: Detection of IPs rotating multiple User-Agents within a short window
* Improved: Suspicion score threshold lowered to catch more advanced bots

= 1.0.7 =
* Improvement: Fine-tuned bot fingerprinting for better precision.

= 1.0.6 =
* Fix: Daily metrics now stored in durable database (prevents data loss on cache clear)
* Fix: Incorrect bot classification on local development environments
* Database: Added atomic increment and JSON map update methods for reliable metric collection
* Performance: Removed cache-to-database sync cron (data written in real‑time now)
* Stability: Eliminated race conditions using atomic database operations
* Improvement: Simplified browser validation for accurate localhost testing
* Improvement: Enhanced bot detection accuracy with refined User-Agent analysis (reduced false positives)
* Performance: Unified cache clearing on install, update, activation, and deactivation
* Performance: Optimized lifecycle operations for better reliability

= 1.0.5 =
* Fix: Database table creation bug on activation resolved
* Update: Bot detection patterns upgraded with 1500+ new signatures (GPTBot, ClaudeBot, AmazonBot, etc.)
* Improvement: Better User-Agent parsing and reduced false positives
* Performance: Faster bot detection with lower memory usage
* Stability: Improved error handling for DB updates and cron jobs

= 1.0.4 =
* Feat: Bot traffic detection – separate human vs bot pageviews
* Feat: Bot anomaly alerts – spike/drop with Top 3 bots
* Dashboard: New “Bot Alerts” KPI card and bot pageviews column in history
* Dashboard: Bot alert cards with top bot names and recommendations
* Performance: Combined 1500+ bot pattern regex in a single static file
* Database: Added bot_pageviews and top_bots_json columns to daily_stats

= 1.0.3 =
* Fix: Alert messages now fully translatable via WordPress i18n
* Database: Removed redundant “title” column

= 1.0.2 =
* Added RTL support for admin dashboard

= 1.0.1 =
* Fix: Prevented duplicate alerts in digest cards
* Feat: Added percentage change for 404 errors

= 1.0.0 =
* Initial release
* Traffic drop/spike detection
* 404 surge detection with Top 404 URLs
* Dashboard (critical issues, digest, alerts, 7‑day history)
* Actionable recommendations
* Daily WP-Cron scans

== Upgrade Notice ==

= 1.3.0 =
This release improves bot detection and traffic measurement accuracy with new browser-environment and navigation-behavior signals, helping identify automated traffic previously miscounted as human visits. Update to benefit from these improvements.

= 1.2.9 =
New RFC 9421 signature detection and accurate IP resolution behind proxies, with fewer false positives for VPN users. Safe automatic update.

= 1.2.8 =
Expands scanner probe URL patterns for improved bot detection. Safe automatic update.

= 1.2.7 =
New scanner probe detection for suspicious URLs, plus clearer alert details — "Typical daily" replaces "7-day average", and percentages switch to absolute numbers on low-traffic sites so alerts are never misleading.

= 1.2.6 =
Introduces a new adaptive anomaly detection engine with a simplified Sensitivity setting. Existing threshold settings are migrated automatically. Recommended to review the new Sensitivity page after updating.

= 1.2.5 =
Adds detection for HeadlessChrome brand in Sec-CH-UA and internal Next.js middleware headers. Safe automatic update.

= 1.2.4 =
Fixed missing traffic spike icons in warning and critical email alerts. Safe automatic update.

= 1.2.3 =
Improved alert display consistency – top items (404 URLs, bot names) now always show the 3 most frequent entries. Safe automatic update.

= 1.2.2 =
Alert metadata now uses the correct metrics for each alert type, improving accuracy and consistency across alerts. Safe automatic update.

= 1.2.1 =
Improved email sender identification for daily digest notifications with a dedicated sender name and email address. Safe automatic update.

= 1.2.0 =
New daily email digest and three-level severity for traffic spike alerts. Safe automatic update.

= 1.1.1 =
New bot detection signals, alert patterns, and related-activity context. Safe automatic update – review alert threshold settings.

= 1.1.0 =
New settings page for managing alerts and thresholds, plus major bot detection improvements including behavioral analysis, Firefox client-hints support, and a cleaner scoring architecture. Safe automatic update – review the new settings to customize your alert thresholds.

= 1.0.8 =
Atomic burst detection, retroactive bot pageview correction, and PHP 8.1+ fixes. Safe automatic update.

= 1.0.7 =
Fine-tuned bot fingerprinting for better precision. Safe automatic update – no action needed.

= 1.0.6 =
Daily metrics now stored in durable DB to prevent data loss on cache clear. Fixed bot classification for local dev. Improved bot detection accuracy with fewer false positives. Optimized cache handling. Safe auto-update – no action needed.

= 1.0.5 =
Fixes a critical table creation bug on activation and adds 1500+ new bot signatures. Detection accuracy improved. Safe automatic update – no manual action required.

= 1.0.4 =
Adds bot traffic detection, bot anomaly alerts, and new dashboard cards. Includes database schema changes (new columns). Safe automatic update.

= 1.0.3 =
Makes alert messages translation‑ready and removes a redundant database column. Safe automatic update.

= 1.0.2 =
Added RTL support for the admin dashboard. Safe automatic update.

= 1.0.1 =
Removes duplicate digest entries and adds 404 change percentage. Safe automatic update.

= 1.0.0 =
Initial release.

== Source Code ==

Proactive Site Advisor is open source and licensed under GPL-2.0-or-later.

[View the source code on GitHub](https://github.com/proactive-site-advisor/proactive-site-advisor)
