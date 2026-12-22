=== Proactive Site Advisor – Privacy‑First Anomaly Alerts ===
Contributors: zheynlab
Tags: anomaly detection, site monitoring, traffic alerts, 404 errors, bot detection
Requires at least: 6.1
Tested up to: 7.2
Requires PHP: 7.4
Stable tag: 1.2.9
License: GPL-2.0-or-later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Get early warnings on traffic drops, 404 surges, and bot spikes. Privacy‑friendly anomaly detection that tells you when, why, and what to check next.

== Description ==

= Your site talks. Don't wait until it screams. =

Most site problems — ranking drops, broken links, bot attacks — don't show up in your dashboard. They simmer silently until a visitor complains or your SEO takes a hit. Proactive Site Advisor acts as your first line of defense. It starts collecting daily traffic, 404, and bot data immediately after activation, builds a 7-day baseline to understand your site's normal patterns, and then alerts you as soon as something deviates from that baseline.

No Google Analytics needed. No external services. No complicated dashboards. Just clear, actionable alerts inside WordPress.

= What Proactive Site Advisor Does (and Doesn't Do) =

**Does:**
* Detects anomalies in human traffic, 404 errors, and bot activity.
* Separates human traffic from bot traffic so your metrics stay accurate.
* Tells you when something changed, why it likely happened, and what to check next.

**Doesn't:**
* Block bots or change how requests are handled.
* Fix broken links, traffic drops, or server errors automatically.
* Send your data to external services or third parties.

= Why Proactive Site Advisor? =

**Alerts you can actually act on**
When an anomaly is detected, you don't just get a number. You get a human-readable summary that tells you what changed, what it means, and exactly what to check next.

Here’s a real example of a traffic drop alert:

> **Traffic — August 2, 2026**
>
> **Traffic dropped by 41%**
> Your human traffic decreased sharply compared to recent activity.
>
> *What this means:*
> A decrease in human traffic means fewer real visitors reached your site compared to your normal activity. This does not always indicate a problem and can happen after website changes, availability issues, visibility changes, broken links, or changes in visitor behavior.
>
> *Why this alert?*
> The decrease is substantially beyond your site's normal range and warrants prompt investigation.
>
> Today: 445 · Typical daily: 754 · Change: -41%
>
> *Pattern:*
> This alert has appeared for the second consecutive day.
>
> *Related activity:*
> Detected together with: 404 Errors, Bot Activity.
>
> *What you should check next:*
> - Verify that your most important pages are available and responding correctly.
> - Review major recent changes, migrations, deployments, or settings updates that may have affected visitor access.
> - Check that your site is loading normally and important pages are accessible.
> - Review recent content updates, deleted posts, or changes to important pages.

404 alerts include the top 3 broken URLs with fix suggestions. Bot alerts list the top 3 crawlers by name with visit counts and context.

This is just the beginning. The free plugin will keep improving with new read‑only integrations and detection refinements, while more advanced anomaly types — like slow page detection and server error surge detection — are planned for the Pro version.

**Built for privacy and performance**
The plugin never phones home. All data is collected, summarized, and stored inside your own database. We use lightweight tables that hold only the last 7 days of aggregated metrics. No personal visitor data is ever saved. No cookies. No front‑end scripts. GDPR‑friendly by design.

**Adaptive detection, zero‑configuration monitoring**
Install, activate, done. The plugin starts logging data from day one and begins anomaly detection after a 7-day baseline period. The detection engine automatically adapts to your site's traffic scale — a small blog and a high-traffic store are measured on their own terms. No API keys, no tracking codes, no setup wizard. Optional settings are available under **Site Advisor → Settings** if you want to tune alert sensitivity or email notifications.

= Features =

* **Human traffic anomaly alerts** – Detects unusual traffic drops and spikes against your site's 7-day baseline.
* **404 error surge alerts** – Highlights the top 3 broken URLs with hit counts and practical fix suggestions.
* **Bot activity monitoring** – Identifies known crawlers, separates detected bot traffic from human pageviews, and alerts you to unusual crawler activity.
* **Adaptive alert sensitivity** – Choose Low, Normal, or High sensitivity, with automatic tuning and optional manual thresholds.
* **Actionable alert insights** – Explains what changed, why it matters, related activity, and what you should check next.
* **Automatic daily monitoring** – Collects and analyzes completed-day metrics automatically, without manual scans.
* **100% local processing** – Monitoring data stays in your WordPress database. No external analytics services or API connections required.
* **Future-ready** – Free roadmap adds read-only analytics and security integrations; advanced anomaly types like slow pages and server errors are planned for Pro.

= Privacy & Performance by Design =

* **Truly self‑hosted** – All statistics stay in your WordPress database. We never see your data.
* **No personal data** – Only daily summaries. No IP addresses, no cookies.
* **Ultra‑light footprint** – Lightweight background processing, zero front-end impact.
* **GDPR/CCPA friendly** – No cookies, no cross‑site tracking, no consent banner needed for monitoring.

= Who is Proactive Site Advisor for? =

* **Site owners who hate surprises** – Know the moment traffic dips or errors rise, before clients notice.
* **Agencies managing multiple sites** – Proactive alerts let you fix issues before reports go out.
* **SEO and content teams** – Catch 404s and broken links instantly, protecting your rankings.
* **Privacy‑conscious WordPress users** – Get site insights without giving data to third parties.

= Watch a Quick Demo =

[Watch the demo](https://youtu.be/m6ZQkGUT8e0)

== Installation ==

1. Download the plugin zip file.
2. In your WordPress dashboard, go to **Plugins → Add New → Upload Plugin**.
3. Choose the zip file and click **Install Now**, then **Activate**.
4. Visit the new **Site Advisor** menu in your admin sidebar.

That's it. No required configuration, no API connections to set up. Proactive Site Advisor starts collecting data immediately. Optional settings are available under **Site Advisor → Settings** if you want to tune sensitivity or email alerts.

== Frequently Asked Questions ==

= Will the plugin fix problems automatically? =
No. It's an advisor, not an autopilot. It tells you what's wrong and what to check, so you stay in full control.

= Where does the traffic and 404 data come from? =
The plugin hooks into WordPress to log page views and 404 errors. Data is aggregated daily and old raw logs are deleted – only the summarized metrics stay.

= When do the scans happen? =
At the end of each day, via WordPress Cron. You don't need to click anything.

= How does it know something is wrong? =
It compares yesterday's numbers to a robust statistical baseline built from the previous 7 days (median + MAD, with a count-aware noise floor). Only changes that are both statistically unusual and practically meaningful for your site trigger an alert. During the first 7 days after activation, the plugin only builds the baseline and does not generate alerts. Anomaly alerts can appear from day 8 onward.

= Why don't I see alerts immediately after activation? =
The plugin needs 7 full days of data to understand your site's normal traffic, 404, and bot patterns. After that baseline is built, it starts comparing daily values and generating alerts only when a real anomaly is detected.

= What exactly does a 404 alert show? =
The three most-hit broken URLs from that day, with the number of hits and a plain‑English suggestion (e.g., "Set up a redirect from /old-page to /new-page").

= What does a bot alert show? =
The top three bot names (like Googlebot, AhrefsBot) with visit counts and context on whether their activity is unusual.

= Can I control how sensitive the alerts are? =
Yes. Under **Site Advisor → Settings → Sensitivity**, you can choose between Low, Normal, and High. The engine adjusts automatically based on your choice. Advanced users can also turn off auto-tuning and set manual thresholds for traffic, 404, and bot metrics separately.

= Will you add more alert types and integrations? =
Absolutely. Upcoming free releases will add read‑only integrations with popular analytics plugins such as WP Statistics, Burst Statistics, MonsterInsights, and Site Kit by Google. Later free security signal integrations are planned for Wordfence and Solid Security. Advanced anomaly types like slow page detection and server error surge detection are planned for the Pro version.

= Is it free? =
The core plugin is and will remain free, licensed under GPL-2.0-or-later. A Pro version with advanced features is planned for the future, which will help support ongoing development.

= Does it affect site speed? =
No. The plugin has zero front‑end footprint. All processing happens in the background after page load, using efficient database queries. Your visitors won't notice it.

== Screenshots ==

1. Main dashboard with weekly digest, critical issue indicator, and 7-day history.
2. Traffic drop alert with percentage change, impact summary, and an action checklist.
3. 404 surge alert showing the top 3 broken URLs with hit counts and redirect suggestions.
4. Bot activity alert with top 3 detected crawlers and a summary of the change.
5. Alerts settings page — choose which anomalies should be monitored.
6. Sensitivity settings page — pick Low, Normal, or High, or open Advanced for manual thresholds.
7. Daily digest email — the summary email sent after each monitoring cycle.

== Changelog ==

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
Source code and build tools are available at: [GitHub Repository](https://github.com/proactive-site-advisor/proactive-site-advisor)
