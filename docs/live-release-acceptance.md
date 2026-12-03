# Phase 06.3 — Live GitHub release acceptance

Status: implementation candidate, 0.2.0-alpha.6. No runtime API/dependency change. This is the next open gate after merged PR #12; Phase 07.3.1 remains behind public release acceptance. Do not equate merged or simulated transport tests with live acceptance.

## Publication sequence (explicit maintainer action)

1. While main is alpha.5 at `fb2b6b749039280be598e394ba920267d8d645ac`, verify its successful exact-main Framework CI and Compatibility push runs and available release candidate. Obtain explicit version/commit approval, run the existing Tagged GitHub Release workflow with publish=false, then publish=true after review. Do not merge alpha.6 first if alpha.5 is the intended prior public release. The existing main-only release policy is unchanged.
2. Review and merge this alpha.6 candidate after fresh final-head checks; repeat the exact-main CI and explicitly approved release process for alpha.6. If alpha.5 was not published before main moved, select a new approved updater-capable release pair; never force-move a tag or bypass the gate.
3. On main run **Live GitHub release acceptance** (live-release.yml) with the two versions and full approved source commit SHAs. The workflow has contents:read only, uses public unauthenticated GitHub endpoints, installs on fresh service DBs and disposable WP 6.9/PHP 8.3 single-site and network-active multisite. No publish, secrets, or production site access.

## What is verified

- Both tags must be lightweight and point directly at their approved commits. Both releases must be public prereleases with exact asset sets, uploaded state, bounded sizes, API-provided SHA-256, canonical URLs and no unsafe redirect. Download the entire release bundles, verify SHA256SUMS, build/version/commit provenance, internal ZIP manifest and update metadata; recheck tag and release identity.
- Install the prior public ZIP manually; seed two consumers using REST and site-local fixtures. Check stable default does not offer a preview. Opt in explicitly to preview and require that the actual updater selects the approved target (do not override its selection). Real core bulk update and real WP-CLI update; observe GitHub API, metadata and package HTTP responses without logging signed CDN URLs. No HTTP mocking. Compare each installed file to the independently downloaded target ZIP, check consumer documents, active plugins, REST and trusted reader across fresh processes and sites. Manual rollback to prior ZIP and no-update behavior after target install.
- Single-site also runs the actual scheduled core update check with native opt-out then opt-in, real local HTTP fatal-error loopback, and full installed-file/data checks. The workflow denies unrelated automatic component updates and outgoing mail on disposable sites. Multisite native upgrade and data isolation are exercised; network cron and actual relocation to a reviewed destination remain separate staging gates.
- Test inputs must be supported 0.2.0 alpha versions (at least alpha.4), strictly increasing, distinct full commit IDs. If a newer release supersedes the target, rate limits occur or real assets are missing, fail closed. Do not fake the target or bypass the updater. Run only on an explicitly approved test pair.

## Evidence and signoff

Record workflow/run links, both tags and commits, install asset hashes, exact single-site/network results and any failures in development-phases.md. Normal PR CI exercises the offline preflight unit tests and shell/PHP syntax, not the live dispatch. Actual public release transport remains unverified until the manual live workflow passes. Review security/license inventory and approved repository relocation bridge/manual fallback before stable release. No stable publication without explicit version and maintainer signoff.
