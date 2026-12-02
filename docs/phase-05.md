# Phase 05 — Hardening & Developer SDK (candidate)

## Scope and compatibility
Stacked on the Phase 04 correction. Product header 0.1.0-alpha.5. Public PHP API stays 1.1.0, REST v1 and schema v1 unchanged. No new runtime or development dependencies. The SDK is documentation and executable consumer examples, not a new renderer ABI or a consumer-selectable adapter.

- Registry, menu, asset loader and settings authorization are bound to the site that bootstrapped the runtime. switch_to_blog() does not load the target site's active plugins/theme; a different site context cannot reuse the original registry or issue settings operations. Restore the original context; use a new request to register consumers on another site. Recheck access after normalization and before writing. This is not a security sandbox against arbitrary installed PHP or hooks switching site inside a storage operation.
- Stored documents must remain within the 200-field and 250,000-byte canonical JSON bounds. Corruption fails closed, never triggers automatic repair or deletion.
- Prevent a second browser save while a request is in flight, even before React rerenders the disabled controls.
- Test URL identity shadowing and malformed/oversized storage. Existing REST authorization, nonce and previous regressions stay enabled.

## Compatibility gates

| Environment | Coverage |
|---|---|
| PHP 8.3 / WordPress 6.9 / MySQL 8.4 | Full quality, clean ZIP, browser tests on Chromium, Firefox, WebKit; additional pretty REST subdirectory roundtrip |
| PHP 8.4 / WordPress 6.9 / MySQL 8.4 | Locked build, PHP unit tests, real ZIP and CLI integration |
| PHP 8.3 / WordPress 7.1.5 / MySQL 8.4 | Locked build, PHP unit tests, real ZIP and CLI integration |
| PHP 8.3 / WordPress 6.9 multisite | Network-active framework, different site-local consumers and storage, switched-context rejection, network admin exclusion |
| PHP 8.3 / WordPress 6.9 rollback | Build exact alpha.4 commit 3673e86b3b800ab2d003d497b2e70bd8bb7c2474, replace ZIP and re-upgrade; preserve settings |
| PHP 8.3 / WordPress 6.9 / Redis 7.4 | Redis Object Cache 3.0.2, verified plugin checksums, cross-process persistence probe, settings integration and deletion invalidation |
| PHP 8.2 | Entry guard only; unsupported |

All rows are proposed test jobs, not support claims until CI passes. WordPress 7.1.5 was selected from the official stable release archive on 2026-12-02; prerelease 7.2 is not a production support target. PHP compatibility guidance: https://make.wordpress.org/core/handbook/references/php-compatibility-and-wordpress-versions/ . A WebKit Playwright run is not proof of Safari on every OS/device.

## SDK and operational guidance
See [consumer quickstart](developer/quickstart.md) and [upgrade and rollback](developer/upgrade-rollback.md). Existing plugin, add-on and theme examples remain independent of host Composer and Node. Built-in field builders remain the only supported extension mechanism.

## Outstanding release gates
Memcached/other cache backends, broader per-site activation in multisite, MariaDB and PHP 8.5, browser a11y audit and security/release review remain open. The first 7.1.5 matrix job failed before framework execution: long paths were truncated during WP-CLI core archive extraction and checksum verification correctly failed. The revised harness uses the official 7.1.5 ZIP and retains the core checksum gate. The new pretty/subdirectory, rollback and Redis scenarios require actual passing CI before claims. Redis Object Cache is an external, version-pinned CI fixture, never included in the framework ZIP. Reference: https://wordpress.org/plugins/redis-cache/ . No automatic migration or public release. Keep all PRs separate until maintainer review.

## Final browser follow-up
Both final compatibility runs passed all five jobs, including Redis and candidate rollback. Baseline E2E passed 12/12; the pretty/subdirectory test failed on the WordPress core users/me endpoint with an HTML 404 before ChapClick loads. The test router now clears CLI PATH_INFO when emulating an internal rewrite and asserts the public REST index and namespace before running authenticated browser tests. Retain the failure as an open gate until the new run succeeds. PRs 3 and 4 were merged into stacked bases, not main; PR 5 targets main to carry the remaining cumulative changes.
