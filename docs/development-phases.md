# Development phases and agent handoff

This is the durable cross-agent execution ledger for ChapClick Framework. Read with [ROADMAP](../ROADMAP.md), [AGENTS](../AGENTS.md), [architecture](../ARCHITECTURE.md), [contracts](contracts/public-api.md) and [ADRs](adr/README.md). English source/docs are intentional. Live GitHub and exact checked-out source take precedence over a stale snapshot; do not depend on chat history.

## Baseline and status vocabulary

Snapshot: main `c8769551b9f9133e6ef2b3cd30c4da07c2087ab1` (alpha.8 / API 1.5.0, merged and CI passed, not public). Latest observed public release alpha.7. PR #18 proposes alpha.9 / API 1.5.0; PR #17 proposes alpha.10 / API 1.6.0 with the hotfix integrated. Preserve alpha.8 release opportunity. Refresh live facts at handoff.

- **Merged:** changes integrated in main or a verified dependency chain reaching main. Does not mean public release or complete acceptance.
- **Verified:** explicit tests passed on a recorded SHA; no inference for future commits.
- **Candidate:** implementation exists but one or more gates remain open.
- **Planned:** future scope, not an implemented contract.

## Phase ledger

| Phase | Deliverable | Observed state / source | Exit or next action |
|---|---|---|---|
| 00 | Vision, contracts, architectural baseline | Recorded in root docs and ADRs | Resolve outstanding ADR decisions before changing public contracts |
| 01 | Foundation, lifecycle, runtime, registry, examples, CI | Merged [#1](https://github.com/yekta-kalantary/chapclick-framework/pull/1) | Preserve compatibility and atomic registration tests |
| 02 | React/shadcn admin, scoped CSS, assets, RTL | Merged [#2](https://github.com/yekta-kalantary/chapclick-framework/pull/2), [phase notes](phase-02.md) | Preserve isolation, browser and fallback tests |
| 03 | PHP schema compiler and React forms | Merged [#3](https://github.com/yekta-kalantary/chapclick-framework/pull/3), [phase notes](phase-03.md) | Shared PHP/TS fixtures and strict decoder |
| 04 | REST, canonical validation, site-local storage | Merged [#4](https://github.com/yekta-kalantary/chapclick-framework/pull/4), [phase notes](phase-04.md) | Preserve capability, nonce, no-write, no-op, hidden/default behavior |
| 05 | Hardening, SDK, compatibility matrix | Merged [#5](https://github.com/yekta-kalantary/chapclick-framework/pull/5), [phase notes](phase-05.md) | Keep multisite, Redis, rollback, dependency/license and browser gates |
| 06.0 | Deterministic candidate ZIP and source | Merged [#6](https://github.com/yekta-kalantary/chapclick-framework/pull/6), [phase notes](phase-06.md) | Independent byte-identical build; no public publication implied |
| 06.1 | Tagged GitHub releases | Merged [#9](https://github.com/yekta-kalantary/chapclick-framework/pull/9) / [#10](https://github.com/yekta-kalantary/chapclick-framework/pull/10), [workflow](phase-06-1.md) | Explicit release dispatch; exact tested main SHA and all permanent assets; alpha.5/6 published |
| 06.2 | Native GitHub updater | Merged [#11](https://github.com/yekta-kalantary/chapclick-framework/pull/11), [contract](phase-06-2.md) | Stable default, preview opt-in, exact verified ZIP; actual remote prerelease acceptance passed |
| 06.3 | Native update and rollback hardening | Merged native candidate [#12](https://github.com/yekta-kalantary/chapclick-framework/pull/12), [phase notes](phase-06-3.md) | PR #13 merged and live prerelease acceptance passed; stable-only gates tracked in #14 |
| 07.1 | Trusted PHP settings reader / typed snapshot | Merged [#7](https://github.com/yekta-kalantary/chapclick-framework/pull/7), [contract](contracts/settings-reader.md) | Preserve read-only behavior and site isolation |
| 07.2 | Explicit bounded settings migration | Merged [#8](https://github.com/yekta-kalantary/chapclick-framework/pull/8), [contract](contracts/migrations.md) | Preserve dry run, guarded commit, locking and source on error |
| 07.3.1 | Number, Email, URL, Radio, Checkbox | Merged and released; live alpha.6 → alpha.7 pending | [Phase 07.3.1](phase-07-3-1.md), shared fixtures, REST/reader/migration/browser regression gates |
| 07.3.2 | Multi Select, Color, Date, Time, Slider | Merged; final and main CI passed; publication pending | [Phase 07.3.2](phase-07-3-2.md) and [ADR 0015](adr/0015-extended-values.md) |
| 07.3.3 | Image, File, Gallery | Implementation candidate; final CI and alpha.8 publication gate | [Phase 07.3.3](phase-07-3-3.md) and [ADR 0016](adr/0016-media-references.md) |
| 07.4+ | Layouts, Repeater, meta/field groups, tables/CRUD, renderer SDK | Planned; split into separate scoped ADRs/PRs | Decide contracts, storage scope, limits, authorization, compatibility and tests per feature; do not introduce password/secrets without separate security ADR |

07.1/07.2 were merged before the release/update priority revision; do not redo them. The 07.3 branch is not proof of a merged feature. 06.1–06.3 prerelease acceptance is recorded below. Stable-only gates remain open; proceed with 07.3.2 as a prerelease candidate.

## Active phase 06.3 — work ledger

Evidence on observed head `5fd84fda237abe1267e635d8f4ca8e47dd5daa0f`: [Framework CI PR](https://github.com/yekta-kalantary/chapclick-framework/actions/runs/46991707628), [Compatibility PR](https://github.com/yekta-kalantary/chapclick-framework/actions/runs/46991707848), [Framework CI push](https://github.com/yekta-kalantary/chapclick-framework/actions/runs/46991674453), [Compatibility push](https://github.com/yekta-kalantary/chapclick-framework/actions/runs/46991674671) all success. Compatibility job logs confirm eight denied pre-install cases, native core replacement with both exact source-built ZIPs, manual file rollback and second upgrade preserving settings on two single-site combinations and network-active multisite ([job 143860152225](https://github.com/yekta-kalantary/chapclick-framework/actions/runs/46991707848/job/143860152225), [143860152006](https://github.com/yekta-kalantary/chapclick-framework/actions/runs/46991707848/job/143860152006), [143860152325](https://github.com/yekta-kalantary/chapclick-framework/actions/runs/46991707848/job/143860152325)). GitHub HTTP is simulated. Revalidate final head after any edits.

| ID | Task | Acceptance / status |
|---|---|---|
| U01 | Exact build, stable default, core discovery and bulk upgrade | Verified at observed head with simulated transport |
| U02 | Offline/rate limit/missing asset/malformed metadata/incompatible/digest/redirect/bad ZIP | Verified at observed head, exact old files and options preserved |
| U03 | Multisite, reader/REST registration, activation, manual rollback | Verified at observed head |
| U04 | Actual WP-CLI plugin update command | Verified on final PR #12 head using simulated GitHub transport |
| U05 | Native automatic update opt-in/out and failure after extraction | Verified on final PR #12 head; live single-site acceptance automated in next candidate; network cron live staging remains open |
| U06 | Repository relocation | Verified denial fixtures on final PR #12 head; actual bridge/move needs approved destination |
| U07 | Permanent tagged prerelease pair and real GitHub transport | Verified public alpha.5 → alpha.6; see evidence below |
| U08 | Maintainer security/license review and stable version | Open; no stable publication until explicit signoff and all release/update gates |

## Release and merge invariants

- Each approved release has a unique version tag, permanent install ZIP, corresponding source, checksums, update.json, release notes and provenance. An Actions artifact alone is not a public release. No arbitrary push publication.
- Native WordPress update via fixed GitHub Releases repository, no credentials or runtime build tooling; default stable, explicit preview, native auto-update policy, verified exact assets and safe fallback. SHA-256 integrity is not an independent publisher signature.
- Keep PHP >=8.3, WP >=6.9, namespace Chapclick, GPL-2.0-or-later, plugin-first architecture and current versioned API/storage/schema constraints. No new dependency or breaking contract without review.
- Use one scoped branch/PR, review source and CI final head/current base, check conflicts/protection, verify merged main tree. Never claim an unexecuted test or automatically choose a stable version. Preserve existing tests.
- Main-only publication currently requires the current main SHA. If alpha.4 was not published before main moves, do not move a tag or bypass the gate: use an explicitly approved first updater-capable alpha.5 and subsequent higher alpha as the staging pair, or separately review a historical-release policy.

## Handoff protocol

1. Read this ledger, ROADMAP, AGENTS, applicable ADRs/contracts, and live main/PR/CI.
2. Select the first open dependency gate; continue its existing branch or create a scoped PR. Identify acceptance tests and blockers first.
3. Implement and test without unrelated changes. Record exact commit, commands, run links, pass/fail/unrun and remaining risks.
4. Update this ledger and phase notes before handoff; report whether branch, main and public release actually changed. A pending CI or unavailable deployment action remains open, never silently waived.

## Verified prerelease acceptance (2026-12-03)

- Public [v0.2.0-alpha.5](https://github.com/yekta-kalantary/chapclick-framework/releases/tag/v0.2.0-alpha.5) points to `fb2b6b749039280be598e394ba920267d8d645ac`; 185695-byte install ZIP SHA-256 `f50d50a6dfcf144dee0a7f5273e37c354c694d6b0210796dbcd1dde257312201`. [Publish run 47047084085](https://github.com/yekta-kalantary/chapclick-framework/actions/runs/47047084085) passed.
- Public [v0.2.0-alpha.6](https://github.com/yekta-kalantary/chapclick-framework/releases/tag/v0.2.0-alpha.6) points to `d4af6a8e984f0a86802dc62af80a654bedccf297`; 185770-byte install ZIP SHA-256 `4bda76f20eb9ae4468bc15c8d344ffec9a84de10433e362d8fcd0b0ce828388e`. [Publish run 47049314084](https://github.com/yekta-kalantary/chapclick-framework/actions/runs/47049314084) passed; exact-main CI [47047630055](https://github.com/yekta-kalantary/chapclick-framework/actions/runs/47047630055) and [47047630002](https://github.com/yekta-kalantary/chapclick-framework/actions/runs/47047630002) passed. Both releases contain all 12 uploaded assets.
- [Live run 47048553000 attempt 3](https://github.com/yekta-kalantary/chapclick-framework/actions/runs/47048553000/attempts/3) succeeded on exact alpha.6 main. [Single-site job 144058669242](https://github.com/yekta-kalantary/chapclick-framework/actions/runs/47048553000/job/144058669242) and [multisite job 144058671141](https://github.com/yekta-kalantary/chapclick-framework/actions/runs/47048553000/job/144058671141) logs verify real GitHub download, native bulk and WP-CLI update, rollback, exact installed bytes/activation/registration/settings, no-update, and single-site scheduled opt-in/out plus real local fatal-error loopback. Attempts 1/2 failed closed on missing alpha.6 and unauthenticated API rate limit. No bypass or synthetic transport in successful acceptance.
- Maintainer authorized prerelease expansion. [Issue #14](https://github.com/yekta-kalantary/chapclick-framework/issues/14) remains open for stable-only security/license signoff, reviewed repository relocation/bridge, and actual network cron staging. No stable publication or relocation is authorized. No live production-host tests are claimed.

## Current Phase 07.3.1 candidate

Implement Number, Email, Url, Radio, Checkbox end-to-end, numeric values and typed getters, API negotiation, shared contract cases, WordPress integration and browser tests. No dependencies or settings identity changes. Candidate alpha.7 requires all final-head/current-base CI and review. Prior CI failures on intermediate head 17c3188498514ad47cd51bdc728da54e2ee93511: TypeScript unchecked RegExp capture, WPCS dynamic exception string and stale API version assertion; corrected in subsequent commits. No final-head pass claimed yet. No publish without approved exact-main release gate.

Intermediate compatibility push [47120900883](https://github.com/yekta-kalantary/chapclick-framework/actions/runs/47120900883) on d919c57cd5db79ea7cf478de2c50a4fdfe03a0ef passed all five jobs; logs show 129 PHP tests / 421 assertions and actual advanced-field REST, typed options, reader, no-op/denied writes and migration in single/cache and both multisite sites. The later head adds native edit-buffer handling, localized invalidValue, scaled binary64 arithmetic and keyboard coverage; all final-head checks must be repeated. [PR #15](https://github.com/yekta-kalantary/chapclick-framework/pull/15) is draft.

## Phase 07.3.1 acceptance and public alpha.7 (2026-12-03)

[PR #15](https://github.com/yekta-kalantary/chapclick-framework/pull/15) merged at `df4946d7b93c1bab52630c7d0729a1d09d354365`; tree `fa01a799126d2031f3f9ed34c41880b799d8702e` equals the tested head `ae7bb34b0eac9c3f7376cbd2b88dbc198e387998`. All 14 final-head jobs passed: [Framework PR](https://github.com/yekta-kalantary/chapclick-framework/actions/runs/47122308656), [Framework push](https://github.com/yekta-kalantary/chapclick-framework/actions/runs/47122297477), [Compatibility PR](https://github.com/yekta-kalantary/chapclick-framework/actions/runs/47122308598), [Compatibility push](https://github.com/yekta-kalantary/chapclick-framework/actions/runs/47122297545). Logs: 129 PHPUnit tests/421 assertions, 82 Vitest tests, 18 browser checks, byte-identical builds and zero npm advisories reported. [Exact-main Framework](https://github.com/yekta-kalantary/chapclick-framework/actions/runs/47123498155) and [Compatibility](https://github.com/yekta-kalantary/chapclick-framework/actions/runs/47123498169) passed. [Preview](https://github.com/yekta-kalantary/chapclick-framework/actions/runs/47124549418) and [publication](https://github.com/yekta-kalantary/chapclick-framework/actions/runs/47124660595) succeeded. [Public v0.2.0-alpha.7](https://github.com/yekta-kalantary/chapclick-framework/releases/tag/v0.2.0-alpha.7) install ZIP 191526 bytes; SHA-256 `67b3d75609a7e98c63f0a8a25fd6d643936e51ac5f4834fe4b97303323b0f0a2`. Prior public alpha.5 → alpha.6 acceptance passed. Actual alpha.6 → alpha.7 public upgrade and consumer-site Lab smoke not yet verified; release and compatibility CI are not a substitute. Maintainer authorized Phase 07.3.2 expansion. Stable-only gates remain in #14.

## Current Phase 07.3.2 candidate

MultiSelect, ColorPicker, DatePicker, TimePicker and Slider; strict bounded flat string lists in values (no nested objects/arrays), canonical order, explicit migration and immutable typed getters. Shared fixture includes 49 value cases and 13 malformed schemas, plus real WordPress integration and browser tests. Native inputs, no added dependencies. All final-head CI required; no pass or alpha.8 release claimed. Public alpha.6 → alpha.7 verification is a separate manual live acceptance run; no dispatch capability used here. Stable publication, reviewed relocation and actual network cron remain separate gates.

## Phase 07.3.2 acceptance (2026-12-04)

[PR #16](https://github.com/yekta-kalantary/chapclick-framework/pull/16) merged at `c8769551b9f9133e6ef2b3cd30c4da07c2087ab1` with tree `fd8311e41c7119743b94e12a8c9cbcc2fde74b8a`, identical to tested head `0dfc73cf4b919800a10fbdda12c5957e0fa443dc`. Four completed successful workflows: [Framework PR](https://github.com/yekta-kalantary/chapclick-framework/actions/runs/47230333403), [Framework push](https://github.com/yekta-kalantary/chapclick-framework/actions/runs/47230325365), [Compatibility PR](https://github.com/yekta-kalantary/chapclick-framework/actions/runs/47230333362), [Compatibility push](https://github.com/yekta-kalantary/chapclick-framework/actions/runs/47230325487). All 14 check conclusions success; one guard status remained in_progress despite success conclusion and completed successful parent run. Logs: 194 PHPUnit / 595 assertions, 146 Vitest, 21 browser checks, 30 packaging tests, PHPStan, reproducible build and zero npm vulnerabilities reported. [Exact-main Framework](https://github.com/yekta-kalantary/chapclick-framework/actions/runs/47232149580) and [Compatibility](https://github.com/yekta-kalantary/chapclick-framework/actions/runs/47232149622) completed successfully; release candidate artifact 15786239133 not expired at inspection. Alpha.8 is not public yet; main must remain at exact tested alpha.8 commit until separately authorized publication (or explicit decision to supersede the version). Public alpha.6 → alpha.7 acceptance remains unverified. Stable-only gates remain in #14.

## Current Phase 07.3.3 candidate

Image, File, Gallery: integer attachment IDs and ordered bounded unique integer lists, exact MIME allowlists, native media modal scoped to owned authorized screens, no extra routes, external URL fetch or attachment deletion. Structural canonical read allows stale references; changed references and explicit migration target require upload_files and current-site attachment read/edit permissions and MIME checks. Shared fixture includes 29 value cases and 11 malformed schemas; real WP and browser tests added. Intermediate TS string[]/number[] conflict fixed at 22568fc6d3381a2079402de27636fcc28850d0ac. Final CI required. Alpha.10 not published or merged. Next milestone after acceptance: Phase 07.4.1 layout extensions (Tabs, Accordion, Fieldset), separate layout contract and accessibility tests.

Intermediate CI run [47233170558](https://github.com/yekta-kalantary/chapclick-framework/actions/runs/47233170558) found PHPStan redundant assertion, missing explicit toggle fixture default and integration expectation not sorted by the existing SettingsDocument key-order contract. Corrected the validator/fixtures without changing storage canonicalization or loosening the assertions. Repeat all final-head checks.

## Open-item reconciliation (2026-12-05)

PR #18 fixes prerelease discovery and native UI styles. Packaging and downgrade-channel fixture fixes are on its head `3fb0705c6f41488746a13b3553efb6bca3159`; final CI and public acceptance must be verified. PR #17 passed all four workflows on `478153818dbddbee31cc31391cfff7a72edc4729`, including native additive Gallery selection. The combined alpha.10 tree must pass fresh CI; both original test suites and hotfix safeguards are retained. The merge/release order is alpha.8 publication, alpha.9 hotfix, then alpha.10 media. No new development is authorized in this cleanup. Stable-only obligations remain in #14.

## Alpha.10 release and live acceptance infrastructure (2026-12-05)

Alpha.8 and alpha.9 published; alpha.8 -> alpha.9 live acceptance [47501455094](https://github.com/yekta-kalantary/chapclick-framework/actions/runs/47501455094) passed both modes. PR #18 merged at `1a5111dd83d012c73f62b5f903ed8e0540642ef7`; PR #17 merged at `7330fb167e9c309d7ef7801525e130ec462a7937`, exact tested tree `b868f2a645e75d584785674f2745295c7209ceb2`. Exact-main CI [47502100253](https://github.com/yekta-kalantary/chapclick-framework/actions/runs/47502100253) and compatibility [47502100204](https://github.com/yekta-kalantary/chapclick-framework/actions/runs/47502100204) passed. Alpha.10 publication [47504082561](https://github.com/yekta-kalantary/chapclick-framework/actions/runs/47504082561) passed; public tag points to that merge commit, all 12 assets uploaded, install ZIP SHA-256 `8c364d0d1f0e4be8f46d8ef04548a32cb51d3deec4627dca787c1e5e7db82f82` (205084 bytes). Live acceptance [47504997857](https://github.com/yekta-kalantary/chapclick-framework/actions/runs/47504997857) single-site passed; multisite attempts 1/2 failed on HTTP 403 rate limit in metadata preflight, not in WordPress. Infrastructure-only correction: step-scoped read-only token for allowlisted metadata calls, bounded retry on explicit throttling, no change to runtime updater or public download verification. Fresh PR and main CI required; then new live dispatch on main using the original published alpha.9/10 commits. Do not republish alpha.10 or claim multisite acceptance before successful evidence. No new feature phase authorized; remaining stable-only gates tracked in #14.
