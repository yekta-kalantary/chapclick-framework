# Phase 06.3 — Native update hardening (candidate)

Product 0.2.0-alpha.5; API 1.3.0 unchanged. This first increment tests the real native WordPress upgrade path, not just individual filters. No new runtime dependencies, persistent shape, public API or updater trust boundary.

## Automated acceptance

- Compatibility CI builds the exact merged alpha.4 commit `3fe04253beec3ad1c7e148dbaeba05597e3f5d33` and the current candidate from locked sources. Neither ZIP is rewritten or repackaged for the successful update. The GitHub HTTP transport alone is simulated with real archive bytes and BUILD-INFO metadata.
- On a disposable single site (PHP 8.4 / WP 6.9 and PHP 8.3 / WP 7.1.5) and network-active multisite (PHP 8.3 / WP 6.9), install alpha.4, snapshot seeded settings and activation state, call core wp_update_plugins(), confirm stable default excludes preview, opt in explicitly, then call Plugin_Upgrader::bulk_upgrade via WP-CLI eval-file.
- Reject stale offers after offline, rate-limit, missing asset, malformed metadata, incompatibility, altered digest, disallowed redirect or non-ZIP package. On fresh WordPress boot compare all installed file hashes to exact old ZIP, site-local settings, registration and active plugins. Successful replacement must match the complete new ZIP; manual rollback and second native upgrade must retain the same consumer data. Network activation and both sites' documents are included.
- Existing tests retain direct filter cases, malformed archive member checks, Redis, REST, browser and reproducible-build gates. CI must actually execute new cases before review/merge.

## Outstanding release gates

The transport fixture is not a real GitHub release. Public alpha.4 and alpha.5 tags/assets, real GitHub API and redirect/download behavior, wp plugin update command, WordPress automatic update opt-in/out scheduling, failure after extraction/rollback, repository relocation/bridge and maintainer security/license review remain outstanding. Use staging and verified database/file backups; no automatic stable publication, no synthetic public release, no claims of independent publisher authentication. No production host mutation in CI.

## Maintainer verification

After exact-main CI and explicit prerelease authorization, use the Phase 06.1 release workflow to publish an updater-capable alpha.4 from its tested commit (or an explicitly approved bridge plan if main-only publication prohibits that historical commit). Install its verified ZIP on staging, then publish a higher reviewed alpha and opt in to preview on staging. Confirm real download and installation using native UI and WP-CLI; exercise network and automatic scheduling separately. Keep manual fallback. Record actual tag, commit, asset hashes, test results and signoff. Stable publication remains disabled until its separate gate is approved.
