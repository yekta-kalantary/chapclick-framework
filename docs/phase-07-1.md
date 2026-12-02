# Phase 07.1 — Public PHP Settings Reader (candidate)

## Scope
Expansion branch stacked on Phase 06, separate from the 0.1.0 release candidate. Product 0.2.0-alpha.1, public API 1.2.0 additive; unchanged REST v1, schema v1, option identity and stored shape. No new dependencies. Do not merge this feature into the initial 0.1.0 candidate or publish before the approved initial release. The product version is a proposed expansion target, not a public release.

- Public SettingsRuntime extends existing Runtime (no interface break); settings(module,page) returns immutable SettingsSnapshot with exact typed getters.
- Trusted PHP reader is accessible after registry freeze regardless of current user; it is not a new REST/AJAX permission route. REST/controller and administrative service keep existing capability checks.
- Shared canonical reader prevents duplicated normalization/default/version rules. Every read resolves registered page, checks site scope before/after storage and before returning. No additional cache; no read-triggered writes or migrations.
- Expected errors exposed as stable, data-free SettingsReadException reasons. No silent fallback for corrupt data. Consumer feature flag example uses safe fallback and checks version.
- Versioned packaging metadata supports the expansion candidate, reads the actual runtime API version from the internal class constant and rejects a mismatched release/API pair; existing reproducibility and license/quality gates remain.

## Acceptance
Unit coverage: additive interface and ranges, early/unknown/site rejection before storage, normalized defaults including false/null, strict getters, snapshot isolation, read freshness, two modules, hidden values, corrupt/migration guards, site switch during read, REST application authorization remains required.
Real WordPress: anonymous and subscriber PHP read, admin REST write observed by a fresh snapshot, earlier snapshot unchanged, same page ID in independent modules, unknown fields, corrupted/old options unchanged, anonymous/subscriber REST GET/PUT denied. Actual demo feature flag disables on corrupt data. Multisite: separate site snapshots and switched-context rejection/restoration. Redis matrix repeats integration using real persistent object cache. All existing quality, packaging, rollback, browser and compatibility gates remain. Record actual results before review.

## Deferred
Migration runner, public settings write APIs, field groups/metadata, custom storage, advanced fields/renderer ABI, secrets, public release and WordPress.org eligibility. A public settings reader is not a security sandbox for installed PHP. See [settings-reader contract](contracts/settings-reader.md).
