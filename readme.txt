=== DPS Maintenance Mode ===
Tags: maintenance, coming soon, site down, coming back, 503
Requires at least: 5.8
Stable tag: 1.3.4
Requires PHP: 7.4
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Robust maintenance mode with page selection, role/IP exceptions, REST + WP-CLI toggles, and bot-friendly delivery.

== Description ==

DPS Maintenance Mode lets administrators enable a proper 503 maintenance state without touching the filesystem. Features include:

* Serve any published page as the maintenance screen, with a branded DP-Solutions default fallback.
* Show the customer logo alongside the bundled DP-Solutions logo. Choose an image from the Media Library or use the existing WordPress logo/site icon automatically.
* Allow specific user roles, IPs, or URL paths to bypass maintenance.
* Trust real visitor IPs when behind proxies/CDNs with configurable header/whitelist controls.
* Let verified search bots (via reverse DNS) continue crawling during maintenance, with clear DNS status; bots stay blocked if DNS verification is unavailable.
* Toggle via the WordPress admin, REST API (`/wp-json/dps-maintenance-mode/v1/toggle`), or WP-CLI (`wp dps-maintenance-mode toggle`).
* Display an admin notice while maintenance is active to prevent accidental forgetfulness.
* Block public REST API access during maintenance by default, while preserving administrator, allowed-role and excepted-IP access.
* Receive normal WordPress plugin update notices from published GitHub releases with an installable ZIP attached.
* Automatically keeps login, registration, and password reset endpoints reachable so you never lock yourself out.
* Supports Oxygen 6+ rendering so the configured maintenance page is shown consistently on frontend URLs during maintenance.

The plugin intentionally returns HTTP 503 with a configurable `Retry-After` header so clients and search engines treat the downtime correctly.

== Installation ==

1. Upload the plugin files to `/wp-content/plugins/dps-maintenance-mode` or install via the Plugins screen.
2. Activate via **Plugins → Installed Plugins**.
3. Navigate to **Settings → DPS Maintenance Mode** to configure the page, exceptions, and retry timing.
4. Use the toggle on the settings screen, REST API, or WP-CLI as needed.

To use the branded default, leave Maintenance Page on “Use the branded default page”. Choose a Customer Logo if the site uses a builder logo that WordPress does not expose as its theme logo, then save changes. Without an image, the site name is shown. Custom published maintenance pages continue to take precedence.

== Frequently Asked Questions ==

= Does it modify `.maintenance` or the filesystem? =

No. The plugin hooks into WordPress requests and returns 503 responses when enabled. You can still use WordPress normally (including visits by allowed roles).

= How does the proxy/IP detection work? =

You can list trusted proxy IPs/CIDRs and optionally mark headers (e.g. `CF-Connecting-IP`) as trustworthy. Only when the actual remote address matches those proxies will explicitly selected headers be used. The proxy must overwrite that header. X-Forwarded-For is ignored; existing installations using it must configure a supported header.

= Can I keep Googlebot crawling while the site is down? =

Yes, when “Allow Search Bots” is enabled the plugin verifies both the `User-Agent` string and the reverse DNS of the requesting IP to ensure it belongs to the claimed crawler. If the required DNS functions are unavailable or verification fails, bots stay blocked. User-agent-only bypass has been removed.

= Is the maintenance page cache-friendly? =

The plugin sends no-cache headers and DONOTCACHEPAGE for maintenance responses. Excepted IPs and verified bots also receive private, no-store headers so their full pages are not shared with other visitors. Upstream caches that answer before WordPress runs still need separate configuration.

== Screenshots ==

1. Settings page with options for maintenance page, exceptions, retry headers, and proxy trust controls.
2. Example fallback maintenance template.
3. Admin notice reminding administrators that maintenance mode is active.

== Security and compatibility ==

This controls WordPress frontend rendering and, by default, public REST API access during maintenance. It is not a confidentiality boundary: static uploads, AJAX, unauthenticated XML-RPC methods, login, cron, intentional exceptions and upstream caches may remain reachable. The REST blocking setting also disables authenticated XML-RPC methods using WordPress's xmlrpc_enabled filter. Use server-level authentication to protect private staging content. Purge page/CDN caches when toggling maintenance mode.

All plugin identifiers use DPS naming: entry file dps-maintenance-mode.php, namespace DPS\MaintenanceMode, option dpsmm_settings, REST route /wp-json/dps-maintenance-mode/v1/toggle, and CLI command wp dps-maintenance-mode. Updates between DPS versions preserve these settings and integrations. There are no legacy aliases or automatic settings migration from the original differently named plugin.

The updater reads dps-maintenance-mode.json from the latest published release at https://github.com/OneScuzzie2k/dps-maintenance-mode/releases/latest/download/dps-maintenance-mode.json. It does not call GitHub's REST API, so hosting servers do not consume the shared unauthenticated API quota for these checks. Only the matching DPS-Maintenance-Mode-X.Y.Z.zip in this repository's release downloads is accepted; branches, bare tags, source archives and prerelease version strings are rejected. No GitHub token is stored on customer sites. Requests to GitHub expose the site's normal network address and HTTP request metadata. Plugin Update Checker v6.0 is bundled under its MIT license in vendor/plugin-update-checker/license.txt. Older API-based installations that are already rate-limited need one manual ZIP replacement to switch to this checker.

Original implementation by TechBright Limited; DPS branding and security revisions in version 1.3.0. GPLv2 or later.

== Changelog ==

= 1.3.4 =
* Fix update checks failing with GitHub API HTTP 403 when the hosting server exhausts its shared API quota.
* Fetch update metadata from a published release asset, without customer-site GitHub API calls or access tokens.
* Validate that updates use a stable version and the matching ZIP from this repository's releases.
* Publish the ZIP, checksum and metadata together from a draft only after the release checks pass.

= 1.3.3 =
* Add a responsive default maintenance page with the customer logo and bundled official DP-Solutions logo.
* Display a clickable dp-solutions.co.uk link directly beneath the DP-Solutions logo.
* Show “The geeks at DP-Solutions are currently updating this website” and a short reassurance that the site will be back shortly.
* Add a customer logo Media Library picker with image-only validation and automatic WordPress logo/site-icon fallbacks.
* Render the default independently of the theme, without theme headers, scripts, external fonts or a remote DP-Solutions logo dependency.
* Preserve custom maintenance pages, 503/Retry-After semantics, private/no-store cache protection, existing security checks and release updates.

= 1.3.2 =
* Restore genuine core sitemap requests when WordPress sets is_home(), retaining enabled-provider checks and all other content guards.
* Require valid core sitemap query variables for core endpoints; allow file-name-only SEO sitemap exceptions only without query strings.
* Discover exception-path selectors from public WordPress query variables and registered post type/taxonomy query variables, including WooCommerce products.
* Retain harmless utm_*, gclid, fbclid, paged, page and lang parameters; allow extensions with dpsmm_exception_safe_query_args.
* Keep plain selector rules pinned to exact scalar values; regex rules cannot opt into selectors.
* Explain that Editor/Author roles need Roles That Bypass access to use the block editor while public REST blocking is active.
* Fail release builds if tests/ or .publish/ appears inside the installable ZIP.

= 1.3.1 =
* Block unknown/disabled core sitemap query exemptions and homepage, front-page and 404 fallthroughs.
* Prevent query-variable smuggling through plain and regex exception paths.
* Add default-on public REST API blocking and disable authenticated XML-RPC methods during maintenance.
* Prevent page caching of excepted-IP and verified-bot responses.
* Reject whole-site plain exceptions and malformed/delimiter-containing regex rules with settings errors.
* Limit uncached bot verification to approximately 30 checks per site per minute; narrow Googlebot DNS suffixes and remove Alexa.
* Clean up settings and verification caches on uninstall, including multisite.
* Add release-only GitHub updates with a bundled update checker.

= 1.3.0 =
* Rename all plugin identifiers, entry filename, settings, REST route and CLI command to DPS naming.
* Reject malformed CIDR masks and invalid runtime ranges; match equivalent IPv6 addresses.
* Require explicit trusted proxy headers and ignore X-Forwarded-For.
* Remove unverified bot bypass; fail closed when DNS functions are disabled.
* Tighten URL exception boundaries and built-in asset/sitemap bypasses.
* Preserve WordPress robots/privacy directives and fix Site Icon size arguments.
* Sanitize REST boolean parameters and preserve all core sitemap pagination pages.


= 1.2.6 =
* Allow browser icon payloads (favicons, Apple touch icons, manifests, and WordPress Site Icon variants) to bypass maintenance enforcement so they continue returning 200/304 instead of 503.
* Halt execution immediately after redirecting `/sitemap_index.xml` to `/wp-sitemap.xml` when no SEO plugin handles sitemaps, preventing stray template rendering after the redirect header has been sent.

= 1.2.5 =
* Improved Oxygen 6+ compatibility by rendering maintenance responses through Oxygen's own themeless/render pipeline.
* Fixed inconsistent maintenance page content on some URLs by aligning the global WordPress query/post context when serving the configured maintenance page.
* Preserved correct maintenance semantics (serve maintenance content directly with HTTP 503 + Retry-After, no blanket redirects).
* Tightened sitemap endpoint detection used for bypass checks.
* Unified bot DNS verification capability checks to require both `dns_get_record()` and `gethostbyaddr()` across runtime and admin messaging.

= 1.2.4 =
* Show DNS lookup status directly below the Allow Search Bots checkbox so admins immediately see whether `dns_get_record()` is usable on their host.
* Added an explicit “Allow search bots without DNS verification” checkbox that only appears when the PHP DNS functions are disabled, letting you temporarily trust user agents (with warnings) instead of silently blocking crawlers.
* Added a Settings shortcut on the Plugins screen for quicker access to the maintenance controls.

= 1.2.3 =
* Stop relying on `post__not_in` inside the core sitemap query; we now filter the generated entries and adjust page counts to avoid the WordPress VIP warning.

= 1.2.2 =
* Removed the manual `load_plugin_textdomain()` call so Plugin Check no longer reports discouraged translation loading (WordPress loads GlotPress strings automatically).

= 1.2.1 =
* Hardened sitemap detection so only legitimate map endpoints bypass maintenance.
* Reserved WordPress login, registration, and lost-password endpoints so the toggle always remains accessible.
* Disabled canonical redirects for the maintenance page to guarantee consistent 503 responses.

= 1.2.0 =
* Restructured plugin into modular includes (Admin, Core, Frontend, REST, CLI).
* Added trusted proxy/header settings and reverse-DNS bot verification.
* Switched to admin notice reminder and removed quick toggle form.

= 1.1.0 =
* Legacy release with basic maintenance toggle and exceptions.

== Upgrade Notice ==

= 1.2.0 =
Existing settings migrate automatically. Review the new proxy/header options if you operate behind a CDN or load balancer.
