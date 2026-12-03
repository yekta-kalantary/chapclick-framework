# Development phases and agent handoff

This is the durable cross-agent execution ledger for ChapClick Framework. Read with [ROADMAP](../ROADMAP.md), [AGENTS](../AGENTS.md), [architecture](../ARCHITECTURE.md), [contracts](contracts/public-api.md) and [ADRs](adr/README.md). English source/docs are intentional. Live GitHub and exact checked-out source take precedence over a stale snapshot; do not depend on chat history.

## Baseline and status vocabulary

Snapshot: main `fb2b6b749039280be598e394ba920267d8d645ac` (0.2.0-alpha.5, PHP API 1.3.0). [PR #12](https://github.com/yekta-kalantary/chapclick-framework/pull/12) merged, exact tested tree verified. No public GitHub Release was found. Next branch `feat/phase-06-3-live-release-acceptance` proposes 0.2.0-alpha.6 and read-only public release acceptance. Refresh live facts at every handoff.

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
| 06.1 | Tagged GitHub releases | Merged [#9](https://github.com/yekta-kalantary/chapclick-framework/pull/9) / [#10](https://github.com/yekta-kalantary/chapclick-framework/pull/10), [workflow](phase-06-1.md) | Explicit release dispatch; exact tested main SHA and all permanent assets; no release observed |
| 06.2 | Native GitHub updater | Merged [#11](https://github.com/yekta-kalantary/chapclick-framework/pull/11), [contract](phase-06-2.md) | Stable default, preview opt-in, exact verified ZIP; actual remote acceptance still open |
| 06.3 | Native update and rollback hardening | Merged native candidate [#12](https://github.com/yekta-kalantary/chapclick-framework/pull/12), [phase notes](phase-06-3.md) | Complete remaining tasks below; do not mark fully accepted until public release/staging evidence exists |
| 07.1 | Trusted PHP settings reader / typed snapshot | Merged [#7](https://github.com/yekta-kalantary/chapclick-framework/pull/7), [contract](contracts/settings-reader.md) | Preserve read-only behavior and site isolation |
| 07.2 | Explicit bounded settings migration | Merged [#8](https://github.com/yekta-kalantary/chapclick-framework/pull/8), [contract](contracts/migrations.md) | Preserve dry run, guarded commit, locking and source on error |
| 07.3.1 | Number, Email, URL, Radio, Checkbox | Planned; wait for 06.3 gates | Define scalar types, null/default/required/range semantics, validators, builders, TS decoder, accessible renderers, fixtures and persistence/reader/migration tests |
| 07.3.2 | Multi Select, Color, Date, Time, Slider | Planned; depends on 07.3.1 | Specify typed arrays/scalars, constraints, canonical formats, conditional behavior and round-trip tests |
| 07.3.3 | Image, File, Gallery | Planned; depends on 07.3.2 | Native WP media integration, attachment IDs/types/capability/site ownership, asset scope, deletion and lifecycle tests |
| 07.4+ | Layouts, Repeater, meta/field groups, tables/CRUD, renderer SDK | Planned; split into separate scoped ADRs/PRs | Decide contracts, storage scope, limits, authorization, compatibility and tests per feature; do not introduce password/secrets without separate security ADR |

07.1/07.2 were merged before the release/update priority revision; do not redo them. The 07.3 branch is not proof of a merged feature. Do not resume 07.3 until 06.1–06.3 acceptance is recorded.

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
| U07 | Permanent tagged prerelease pair and real GitHub transport | Read-only live acceptance workflow implemented in alpha.6 candidate; blocked on explicit release approval, exact main CI and publication of two versions |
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

## Latest merge and next action

Final PR #12 head `306abb958b0bd2fd34bc966bc482e29f72615ddd`: [Framework PR](https://github.com/yekta-kalantary/chapclick-framework/actions/runs/46996686642), [Framework push](https://github.com/yekta-kalantary/chapclick-framework/actions/runs/46996679366), [Compatibility PR](https://github.com/yekta-kalantary/chapclick-framework/actions/runs/46996686632), [Compatibility push](https://github.com/yekta-kalantary/chapclick-framework/actions/runs/46996679353) all success (14 jobs). Merged tree equals tested tree. Public release not observed; main-only publisher requires alpha.5 approval/dispatch before advancing main to alpha.6, otherwise select a new explicitly approved pair. See [live release acceptance](live-release-acceptance.md). No field expansion merge until the release/update gates are recorded.

Exact alpha.5 main push CI is now verified: [Framework CI](https://github.com/yekta-kalantary/chapclick-framework/actions/runs/47041581386), [Compatibility](https://github.com/yekta-kalantary/chapclick-framework/actions/runs/47041581442), both success. Candidate artifact ID 15687939937 (observed unexpired; expires 2026-12-17T05:22:22Z). Public release requires explicit approval and existing workflow dispatch before main advances if alpha.5 is the first intended tag.
