# ChapClick 0.2.0 — expansion candidate

0.2.0-alpha.6 prerelease candidate (API 1.3.0). Exact version and commit in BUILD-INFO.json. Initial 0.1.0 remains separate.

- Add optional SettingsRuntime API 1.2.0 and immutable typed snapshots for trusted PHP.
- Share canonical reads with administrative service; REST capability checks unchanged.
- Preserve site scope, strict value types, defaults, storage/version guards and existing option format.
- Add explicit, authorized per-page settings migration with dry-run, bounded version steps and shared advisory write locks. No new dependencies, arbitrary public writer, secrets or custom renderer/store. Maintenance window and tested backup required; no automatic downgrade or repair.
- Consumers must negotiate API range and fail closed on missing/corrupt settings. Do not expose reader to untrusted callers. Minimum PHP 8.3, WP 6.9. Review exact CI and back up before replacement.

- Add guarded GitHub release automation and verified update metadata. Add native GitHub update discovery and package verification, stable default and explicit preview opt-in. Install this first updater-capable version manually; actual public release/native upgrade validation is pending Phase 06.3.

- Phase 06.3 adds exact-package native upgrade, failure and rollback integration gates. CI results and actual tagged GitHub transport acceptance must be recorded before release; no public publication is implied.

- Follow-up gates exercise WP-CLI update, core auto-update decision, post-install failure rollback and repository relocation denial on disposable installations. Final-head CI and actual public release/staging evidence required.

- Test scheduled core version checks with auto-update opt-out/opt-in and a real local fatal-error HTTP loopback in the single-site matrix; public/network cron staging still required.

- Add read-only public tagged-release acceptance tooling; no public run is claimed until both explicitly approved versions have been released and the workflow succeeds.
