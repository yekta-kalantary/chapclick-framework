# ChapClick 0.2.0 — expansion candidate

0.2.0-alpha.3 prerelease candidate (API 1.3.0). Exact version and commit in BUILD-INFO.json. Initial 0.1.0 remains separate.

- Add optional SettingsRuntime API 1.2.0 and immutable typed snapshots for trusted PHP.
- Share canonical reads with administrative service; REST capability checks unchanged.
- Preserve site scope, strict value types, defaults, storage/version guards and existing option format.
- Add explicit, authorized per-page settings migration with dry-run, bounded version steps and shared advisory write locks. No new dependencies, arbitrary public writer, secrets or custom renderer/store. Maintenance window and tested backup required; no automatic downgrade or repair.
- Consumers must negotiate API range and fail closed on missing/corrupt settings. Do not expose reader to untrusted callers. Minimum PHP 8.3, WP 6.9. Review exact CI and back up before replacement.

- Add guarded GitHub release automation and verified update metadata. WordPress self-update is not yet implemented; manually install the complete release asset.
