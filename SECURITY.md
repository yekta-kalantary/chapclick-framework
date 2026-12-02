# Security policy (draft)

Before public release, enable a private reporting channel (GitHub private vulnerability reporting preferred), name maintainers and publish verified contact details. Do not invent a security email or response SLA. Until configured, this document is a design policy, not an operational reporting service.

## Threat model

Untrusted browser input, low-privilege users, CSRF, XSS, malicious serialized schema/option data, accidental consumer ID collisions, supply-chain compromise, update channel collision. Trusted installed PHP plugins execute in the same process and can bypass ordinary framework checks; ChapClick is not a security sandbox.

## Required controls

- WP cookie + wp_rest nonce for admin REST; per-page capability and later per-object capability checks.
- Validate schema/shape/types/lengths and allowlisted keys on server before any write. Escape rendered HTML/attributes, use plain text in React, never evaluate schema code.
- Use WP APIs for persistence, no user-selected option keys. Deny missing/invalid module/page; no permissive fallbacks.
- Local assets, scoped styles, no hidden telemetry, no remote executable code. Lockfiles, dependency audits, license review, scoped PHP dependencies where required.
- Avoid sensitive request logging and stack traces. No secret fields in MVP. Protect authenticated responses from shared cache.
- No automatic destructive migrations; document backups and compatibility.

## Vulnerability response

Triage privately, reproduce with safe fixtures, assess affected versions, patch and test against minimum and supported versions, publish advisory and fixed release, document consumer upgrade/rollback. Coordinate disclosure; never include exploit secrets or production data. Define supported versions and reporting process before 0.1.0 publication. Initially support latest 0.1.x only, proposed pending maintainer review.

## Trusted PHP reader (0.2.0 expansion candidate)
SettingsRuntime is a read-only API for installed trusted PHP, not a user authorization surface. It permits reads without an administrator, but existing REST/admin capability and nonce checks remain mandatory. Never pass arbitrary request-controlled module/page identifiers or expose whole snapshots to unauthenticated callers. Consumer projections must authorize and escape output; no secrets are supported. Scope guard and expected data-free errors are specified in docs/contracts/settings-reader.md.

## Explicit migrations (0.2.0-alpha.2)
MigrationRuntime requires a logged-in user with registered page capability; no automatic migration or new HTTP entry. Registered callbacks are trusted PHP and must be pure. Maintenance window and backup required; advisory lock only coordinates framework writers on a compatible single primary database. No blanket guarantee after uncertain writes; inspect and restore from verified backup if necessary. See docs/contracts/migrations.md.

## GitHub updater (alpha.4 candidate)
The updater trusts the configured GitHub repository over HTTPS and requires API asset digests plus package identity/manifest checks. This is not a separate publisher signature or protection from hostile installed PHP. Use the canonical plugin path, ZipArchive and native WordPress update authorization. No credentials sent by updater or arbitrary repository URL accepted. See docs/phase-06-2.md for limitations and remaining release gates.
