# ADR 0010 — Trusted PHP read-only settings contract

Date: 2026-12-02. Status: implemented expansion candidate; review pending.

Context: consumer business logic must access configured settings even when a visitor, cron or WP-CLI runs without an administrator. Coupling consumers to hashed option keys or internal store would freeze storage internals. Applying admin capability to all PHP reads would make legitimate frontend feature flags unusable.

Decision: introduce additive SettingsRuntime extends Runtime with settings(module,page): SettingsSnapshot. Immutable scalar snapshot and strict getters, typed public read errors, registered frozen page and current bootstrap site only. Share canonical read implementation with administrative service, keeping its capability checks and separate guards. No new REST route, write API, global facade, additional caching or automatic repair. API 1.2.0; initial 0.1 release remains separate.

Alternatives: direct get_option (leaks internals and bypasses validation); adding method to existing Runtime (breaks implementors); admin capability on trusted PHP (breaks cron/visitors); returning mutable raw arrays (weaker contracts); cross-site registry cache (incorrect without reloading consumers).

Consequences: installed PHP is already trusted and can select any registered module/page; module identity is not authentication. Consumers must authorize and escape any projection to untrusted callers. Snapshot is not revocable; do not retain across site switches. Hidden values are not secret. Version/unknown/corruption failures must be handled explicitly. New API is opt-in via capability/interface negotiation. No persistent-format change.

Verification: unit and real WordPress/Redis/Multisite tests, independent modules, defaults, freshness, strict types, no write, REST auth unchanged, switched site guard, old runtime compatibility. See docs/contracts/settings-reader.md and docs/phase-07-1.md.
