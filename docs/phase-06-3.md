# Phase 06.3 — Native update hardening (candidate)

Product 0.2.0-alpha.5; API 1.3.0 unchanged. This first increment tests the real native WordPress upgrade path, not just individual filters. No new runtime dependencies, persistent shape, public API or updater trust boundary.

## Automated acceptance

- Compatibility CI builds the exact merged alpha.4 commit `3fe04253beec3ad1c7e148dbaeba05597e3f5d33` and the current candidate from locked sources. Neither ZIP is rewritten or repackaged for the successful update. The GitHub HTTP transport alone is simulated with real archive bytes and BUILD-INFO metadata.
- On a disposable single site (PHP 8.4 / WP 6.9 and PHP 8.3 / WP 7.1.5) and network-active multisite (PHP 8.3 / WP 6.9), install alpha.4, snapshot seeded settings and activation state, call core wp_update_plugins(), confirm stable default excludes preview, opt in explicitly, then call Plugin_Upgrader::bulk_upgrade via WP-CLI eval-file.
- Reject stale offers after offline, rate-limit, missing asset, malformed metadata, incompatibility, altered digest, disallowed redirect or non-ZIP package. On fresh WordPress boot compare all installed file hashes to exact old ZIP, site-local settings, registration and active plugins. Successful replacement must match the complete new ZIP; manual rollback and second native upgrade must retain the same consumer data. Network activation and both sites' documents are included.
- Existing tests retain direct filter cases, malformed archive member checks, Redis, REST, browser and reproducible-build gates. CI must actually execute new cases before review/merge.

## Outstanding release gates

The transport fixture is not a real GitHub release. Public tagged prerelease pair, real GitHub API and redirect/download behavior, live network scheduling, repository relocation/bridge and maintainer security/license review remain outstanding. WP-CLI, scheduled single-site auto-update and post-install rollback passed in CI with simulated GitHub transport at the final PR #12 head. Use staging and verified database/file backups; no automatic stable publication, no synthetic public release, no claims of independent publisher authentication. No production host mutation in CI.

## Maintainer verification

After exact-main CI and explicit prerelease authorization, use the Phase 06.1 release workflow to publish an updater-capable alpha.4 from its tested commit (or an explicitly approved bridge plan if main-only publication prohibits that historical commit). Install its verified ZIP on staging, then publish a higher reviewed alpha and opt in to preview on staging. Confirm real download and installation using native UI and WP-CLI; exercise network and automatic scheduling separately. Keep manual fallback. Record actual tag, commit, asset hashes, test results and signoff. Stable publication remains disabled until its separate gate is approved.

## Follow-up hardening

The initial implementation at `5fd84fda237abe1267e635d8f4ca8e47dd5daa0f` passed all four CI runs; actual logs are linked in [development phases](development-phases.md). The follow-up adds the real `wp plugin update chapclick-framework` command via the same disposable transport fixture, core `WP_Automatic_Updater::should_update` opt-in/out and incompatible-PHP assertions, stale no-update and repository/asset relocation denials, and a forced post-install error after verifying new files reached the destination. The next fresh process must match the exact old package and unchanged data. These new assertions require final-head CI; no success is claimed yet. The next increment also runs the scheduled core wp_version_check event using WP-CLI on both single-site combinations with auto-update disabled and enabled, real local HTTP fatal-error loopback, and exact old/new files and data checks. This increment requires fresh CI. Network cron execution on actual staging, actual repository bridge/transfer and public GitHub transport remain separate acceptance tasks.

The main-only publisher cannot publish historical alpha.4 after main advances. Use an explicitly approved alpha.5 first install and a subsequent higher approved alpha as the staging pair; do not bypass the existing publisher gate. No release will be published by these CI fixtures.

References: https://developer.wordpress.org/reference/classes/wp_automatic_updater/should_update/ ; https://developer.wordpress.org/reference/classes/wp_upgrader/install_package/ ; https://developer.wordpress.org/cli/commands/plugin/update/ .

## Merge evidence and live continuation

PR #12 merged at `fb2b6b749039280be598e394ba920267d8d645ac`; its tree equals tested head `306abb958b0bd2fd34bc966bc482e29f72615ddd`. Both Framework CI runs (46996679366, 46996686642) and both compatibility runs (46996679353, 46996686632) passed. This is not a public release. The next increment adds [live release acceptance](live-release-acceptance.md) and proposes alpha.6 as the second release; do not skip actual publication and verification.

## Final prerelease acceptance

The actual alpha.5 → alpha.6 public prerelease acceptance passed on 2026-12-03, [workflow run 47048553000 attempt 3](https://github.com/yekta-kalantary/chapclick-framework/actions/runs/47048553000/attempts/3). Both single and multisite passed. See [live release evidence](live-release-acceptance.md) for exact commits, digests and job links. Stable-only security/license signoff, actual network cron and reviewed repository relocation/bridge remain open in [#14](https://github.com/yekta-kalantary/chapclick-framework/issues/14).
