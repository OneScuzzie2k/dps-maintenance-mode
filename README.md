# DPS Maintenance Mode

WordPress maintenance mode with page selection, role/IP/path exceptions, public REST blocking, verified crawler handling, REST and WP-CLI controls, and GitHub release updates. Requires WordPress 5.8+ and PHP 7.4+.

## Install on customer sites

Download the **DPS-Maintenance-Mode-X.Y.Z.zip** asset from [Releases](https://github.com/OneScuzzie2k/dps-maintenance-mode/releases). In WordPress, open Plugins → Add New Plugin → Upload Plugin, upload the ZIP, and activate it. Configure Settings → DPS Maintenance Mode. Use the installable release ZIP, rather than GitHub's automatic source-code archive.

Once this updater-enabled version is installed, later published releases appear in WordPress's normal plugin update screen. Checks run approximately every 12 hours; the Plugins screen also offers a manual Check for updates link. Each site controls whether to enable automatic updates. Merely committing source changes does not offer an update.

For the branded default page, leave Maintenance Page on **Use the branded default page**, choose a **Customer Logo** from the Media Library if needed, and save. The plugin otherwise uses the existing WordPress logo/site icon, falling back to the site name. The official DP-Solutions logo is bundled locally. Selecting a published custom maintenance page continues to override this default.

## Publish an update

1. Change the version in the main plugin header, DPSMM_VERSION, and readme.txt's Stable tag. Add changelog notes and test the change on staging.
2. Commit the changes to main. Automated tests run on PHP 7.4 and 8.4.
3. On GitHub, open **Actions → Test and publish plugin release → Run workflow**, select main, and enter the exact version, such as `1.3.4`. Alternatively push a matching `v1.3.4` tag, or make a commit on main whose entire message is `release: v1.3.4`.
4. The workflow reruns tests and builds the ZIP, SHA-256 checksum and dps-maintenance-mode.json metadata. It uploads all three to a draft, then publishes only after the checks and uploads pass. Sites then discover the new release during their checks.

From 1.3.4, the updater fetches static JSON from the latest published release asset instead of calling api.github.com. This avoids the unauthenticated REST API quota shared by sites on the same hosting IP. No GitHub credential is embedded in the plugin. Metadata must select the matching versioned ZIP in this repository's release downloads; other hosts, source archives, mismatched versions and prerelease version strings are rejected. Repository/release publishing access controls customer updates.

Sites still running 1.3.1–1.3.3 use the previous API-based checker. If that checker is rate-limited, install the current release ZIP once through WordPress's Upload Plugin / Replace current flow. Subsequent checks use the release metadata asset without a GitHub API token.

## Local checks and packaging

```
php tests/security.php
php -d disable_functions=dns_get_record,gethostbyaddr tests/security.php
php tests/updater.php
php tests/default-page.php
node tests/admin-logo.test.js
python tests/package.py
python scripts/build_release.py
```

See SECURITY-REVIEW.md for the security fixes, branded-page changes and live staging checks still needed. Version 1.3.3 includes the branded default page and the sitemap/query-variable hardening developed for 1.3.2. The release workflow runs the checks on PHP 7.4 and 8.4 before publishing. The package builder and release workflow reject archives containing tests/ or .publish/ at any depth. This plugin does not make confidential staging content private at the web-server level.

Existing DPS settings, REST route `/wp-json/dps-maintenance-mode/v1/toggle`, and command `wp dps-maintenance-mode toggle on|off` are retained. The original differently named plugin has no migration alias.

## License

Plugin: GPLv2 or later; original implementation by TechBright Limited, DPS branding and revisions by DPS. The bundled official Plugin Update Checker v6.0 is MIT licensed; see vendor/plugin-update-checker/license.txt. Its optional translation files are omitted; updater text uses English. Full plugin documentation and changelog are in readme.txt.
