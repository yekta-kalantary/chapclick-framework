# Changelog

## Unreleased — Phase 07.3.3 Media fields 0.2.0-alpha.10

- Add Image, File and Gallery attachment reference fields, API 1.6.0, integer IDs and ordered unique integer lists, typed snapshot getters.
- Native WordPress media selection only on authorized owned pages; enforce current-site read/edit and upload capability for changed selections, explicit MIME allowlist, no media deletion or remote fetch.
- Preserve stale references for explicit recovery; add contract, real WordPress capability, migration, deletion and browser regression coverage.

## Unreleased — Hotfix 0.2.0-alpha.9

- Installed prereleases follow the preview channel unless explicitly overridden; stable installations remain stable by default. Existing integrity and WordPress installation guards are unchanged.
- Normalize all 14 previously built-in field types with scoped shadcn-inspired native control styling, shared tokens, local dark mode, RTL and error/focus states. Retain schema and API 1.5.0.
- Add channel, packaging and browser regression coverage; public live release acceptance remains a separate gate.

## Unreleased — Phase 07.3.2 Extended fields 0.2.0-alpha.8

- Add MultiSelect, ColorPicker, DatePicker, TimePicker and Slider, API 1.5.0.
- Add bounded flat unique string lists, canonical selection ordering, typed snapshot getter, strict date/time/HEX/range validation, shared PHP/TS fixtures and WordPress integration/browser tests. No new dependencies or automatic migrations.

## Unreleased — Phase 07.3.1 Advanced fields 0.2.0-alpha.7

- Add Number, Email, Url, Radio and Checkbox builders, strict schema/REST validation and native accessible React controls.
- Add bounded numeric values and typed snapshot getters, API 1.4.0. Preserve existing scalar types, site-local option identity, REST/schema v1, and explicit migration policy.
- Add shared PHP/TS fixtures, real WordPress REST/Options/migration regression tests and browser round trips. Record successful alpha.5 → alpha.6 live acceptance separately from this unpublished candidate.

## Unreleased — Phase 06.3 live release acceptance 0.2.0-alpha.6

- Add a read-only manual acceptance workflow for two exact approved public prereleases; verify tags, uploaded assets, API SHA-256 digests, full bundle checksums and install provenance before installation.
- Exercise actual public GitHub transport through native WordPress discovery, bulk upgrade, WP-CLI, single-site scheduled auto-update and network-active multisite, with exact file/data and manual rollback checks.
- No runtime contract or dependency change; actual public workflow execution, repository relocation and maintainer release signoff remain pending.

## Unreleased — Phase 06.3 native update hardening 0.2.0-alpha.5

- Exercise real WordPress update discovery and Plugin_Upgrader bulk replacement using exact locked alpha.4 and alpha.5 install ZIPs with simulated GitHub transport.
- Check stable channel, stale offers, network failures, metadata, digest, redirect and malformed ZIP rejection; compare every installed member and consumer settings/activation after failure, upgrade and manual rollback on single-site and multisite.
- Extend native integration with actual WP-CLI update command, WordPress automatic-update policy, post-install failure/rollback, no-update and repository relocation denial scenarios.
- No new runtime dependencies, public API, schema or storage changes. Exercise scheduled core auto-update off/on with real local fatal-error HTTP loopback on disposable single-site combinations. Public tagged-package tests, live/network scheduling and maintainer release approval remain pending.

## Unreleased — Phase 06.2 GitHub update engine 0.2.0-alpha.4

- Add first-party native WordPress update discovery, stable/default and explicit prerelease channel, compatibility and cache controls.
- Verify exact GitHub release asset digest, internal archive manifest, identity and safe entries before native extraction. No parallel installer or forced auto-updates.
- Update URI points to the current temporary GitHub repository; first updater-capable version requires manual installation. Full release and actual upgrade tests remain gated.

## Phase 06.1 GitHub release automation 0.2.0-alpha.3

- Generate and verify update.json and complete release asset checksums.
- Add main-only read-only preview and explicitly authorized tag/draft/publish workflow using the exact successful CI artifact.
- Keep stable publication and native updates gated on subsequent phases; no runtime/API changes.

## Phase 07.2 expansion candidate 0.2.0-alpha.2

- Add API 1.3.0 migration contracts, page-scoped steps, bounded explicit dry-run and guarded version replacement.
- Coordinate framework writes with nonblocking named DB locks; reject stale source and uncertain commits without automatic repair.
- Add unit and real database contention, REST, Redis and multisite integration scenarios. No automatic migration or new dependency.

## Phase 07.1 expansion candidate 0.2.0-alpha.1

- Add additive PHP API 1.2.0 SettingsRuntime, immutable SettingsSnapshot and strict typed getters with machine-readable read errors.
- Share canonical read logic with administrative service; trusted PHP reads work without current user while REST authorization remains unchanged. Site scope and read-only semantics tested.
- Preserve prior 0.1.0 release branch; expansion product/API provenance and package gates updated. No new dependencies or stored shape change.

## Phase 06 release candidate 0.1.0-rc.1

- Synchronize product and npm root version; prevent accidental WordPress.org updates via Update URI: false for external packages.
- Deterministic install ZIP, strict package verification, internal manifest, exact source and independently reproduced build gate.
- Export dependency/license inventory, runtime/full audit reports, provenance, SHA-256 and release notes. Read-only CI candidate artifacts; no publication.

## Phase 05 Hardening & Developer SDK candidate

- Bind registry and settings authorization to the bootstrapped site; reject switched-context operations.
- Bound malformed stored documents and prevent overlapping browser save requests.
- Add multisite integration and newer PHP/WP compatibility matrix, WebKit browser coverage, consumer quickstart and rollback runbook.
- No new dependencies or public API changes. Verification and review required before release.

## Phase 04 REST & Storage candidate

- Add capability-protected REST GET/PUT, strict request shape, version and size guards and localized errors.
- Add site-local option store, canonical validation and hidden-field retention, no-op and reread semantics, migration-required guard.
- Connect React forms to real load/save with nonce, server errors, discard and canonical response handling.
- Add pure service, WordPress integration and real browser transport tests. No new dependencies; no public release.

## Phase 03 Schema & Forms candidate

- Add built-in text, textarea, toggle, select, section and grid builders and bounded PHP compiler.
- Introduce additive API 1.1.0, immutable canonical schema snapshot, strict TS decoder, conditional form preview, reset and accessible validation messages.
- Add shared fixtures, unit tests and browser form tests. No persistence yet.

## Phase 02 Admin UI candidate

- Add local React/TypeScript/Vite runtime, root-scoped Tailwind styles and adapted shadcn Button, Card and Dialog.
- Resolve manifest and enqueue only on authorized owned admin screens; missing assets keep a safe PHP fallback.
- Add bootstrap decoder, local portal, direction provider, browser and CSS isolation tests, and packaged frontend notices.
- No settings persistence, field builder or public JS extension API yet.

## Phase 01 Foundation candidate

- Add a guarded plugin entry point, explicit lifecycle, versioned runtime and atomic module/page registry.
- Resolve the draft getter/setter signature collision (ADR 0007); preserve fluent consumer methods.
- Add capability-protected placeholder admin menus and owned-screen tracking, without frontend assets.
- Add independent demo consumers, Composer tooling, unit and guard tests, and ZIP/WordPress smoke scripts.
- No public release; the Composer-generated lock is committed; final CI results and review gates must be recorded before merge.

## Phase 00 design baseline (2026-12-01)

- Defined plugin-first architecture and approved platform minimums.
- Drafted public API, schema, REST, storage and frontend contracts.
- Recorded WordPress.org eligibility blocker, proposed release plan and milestone acceptance criteria.
- No implemented plugin, version tag, compatibility results or published release yet.
