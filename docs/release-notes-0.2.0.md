# ChapClick 0.2.0 — expansion candidate

0.2.0-alpha.10 prerelease candidate (API 1.6.0). Exact version and commit in BUILD-INFO.json. Initial 0.1.0 remains separate.

- Add optional SettingsRuntime API 1.2.0 and immutable typed snapshots for trusted PHP.
- Share canonical reads with administrative service; REST capability checks unchanged.
- Preserve site scope, strict value types, defaults, storage/version guards and existing option format.
- Add explicit, authorized per-page settings migration with dry-run, bounded version steps and shared advisory write locks. No new dependencies, arbitrary public writer, secrets or custom renderer/store. Maintenance window and tested backup required; no automatic downgrade or repair.
- Consumers must negotiate API range and fail closed on missing/corrupt settings. Do not expose reader to untrusted callers. Minimum PHP 8.3, WP 6.9. Review exact CI and back up before replacement.

- Add guarded GitHub release automation and verified update metadata. Add native GitHub update discovery and package verification, historically stable default and explicit preview opt-in; alpha.9 now defaults installed prereleases to the preview channel unless explicitly overridden. Actual tagged alpha.5 → alpha.6 live prerelease acceptance passed on both single and multisite.

- Phase 06.3 adds exact-package native upgrade, failure and rollback integration gates. CI results and actual tagged GitHub transport acceptance must be recorded before release; alpha.7 has been published; alpha.8 remains unpublished.

- Follow-up gates exercise WP-CLI update, core auto-update decision, post-install failure rollback and repository relocation denial on disposable installations. Final-head CI and actual public release/staging evidence required.

- Test scheduled core version checks with auto-update opt-out/opt-in and a real local fatal-error HTTP loopback in the single-site matrix; actual network cron staging still required.

- Read-only live acceptance tooling passed on the published alpha.5/6 pair; see development-phases.md. Stable publication remains disabled.

- Add five advanced scalar field builders, numeric snapshot getters and strict PHP/TypeScript validation. Number is bounded to +/-1,000,000,000 with up to six decimal places; strings are not coerced. Consumer must negotiate API 1.4.0. Existing page types remain unchanged. Back up data before adopting new field types; older framework versions cannot interpret newly persisted numeric values or newer schemas. Explicit migration required for existing field type changes.

- API 1.5.0 adds five extended fields, typed string lists and canonical dates, times and colors. New consumer definitions require API negotiation. Existing storage identifiers and REST/schema major remain; older runtimes fail closed on new definitions/list documents. Use explicit type-change migrations and matching backup/rollback. See [Phase 07.3.2](phase-07-3-2.md).

- API 1.6.0 proposes Image, File, Gallery. Store references only, not binary files or URLs. Older runtimes reject new fields and integer-list values. Require matching consumer code/data backup before adoption. Alpha.8 merged and exact-main CI passed; alpha.8, alpha.9 and alpha.10 public publication remain separate gates at this snapshot. See [Phase 07.3.3](phase-07-3-3.md).

- Alpha.9 hotfix retains API 1.5.0 and adds scoped native form styling and automatic prerelease-channel selection. Alpha.10 incorporates these fixes. Final exact-head CI and public acceptance are separate gates.
