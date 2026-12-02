# ChapClick 0.2.0 — expansion candidate

Unreleased 0.2.0-alpha.1. Exact version and commit in BUILD-INFO.json. Initial 0.1.0 remains separate.

- Add optional SettingsRuntime API 1.2.0 and immutable typed snapshots for trusted PHP.
- Share canonical reads with administrative service; REST capability checks unchanged.
- Preserve site scope, strict value types, defaults, storage/version guards and existing option format.
- No new dependencies, public writer, migrations, secrets or custom renderer/store.
- Consumers must negotiate API range and fail closed on missing/corrupt settings. Do not expose reader to untrusted callers. Minimum PHP 8.3, WP 6.9. Review exact CI and back up before replacement.
