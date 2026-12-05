# Upgrade and rollback runbook

## Before changes
- Inventory the exact installed framework ZIP/version, source commit and SHA-256, consumers and their API version ranges.
- Back up database and plugin/theme files; verify that the backup can be restored. For multisite include every affected site's options and network configuration. Never run disposable CI scripts on a live installation.
- Test the new framework with a copy of the real database on staging. Confirm PHP/WP compatibility, active consumer registration, settings load/save and a denied user/nonce case. Review release notes for changes to schema and settingsVersion.

## Install / verify
- Use a verified complete ZIP, not the GitHub auto-generated source archive. Install/replace only the shared framework plugin, following site policy for maintenance windows. Do not delete consumer options.
- Check every consumer menu, save a non-sensitive test setting, reload and verify the other consumers remain unchanged. Review PHP error logs without recording settings values. Validate REST access and asset loading on owned screens.
- If schema or stored document is incompatible, stop. A 409 migration-required or 500 storage-failed is not permission to erase options.

## Rollback
- Prefer the previous verified framework ZIP with matching consumer versions. Disable dependent functionality during replacement if necessary. Restore database from the tested backup if a consumer migration changed persistent data; restoring plugin files alone cannot reverse a schema change.
- Check active plugin status and API compatibility. Verify stored values before enabling features. Never overwrite an unknown-version document, delete options by prefix, or perform a speculative downgrade.
- Framework deactivation does not delete consumer data. Normal administrative replacement is not an uninstall workflow. Preserve incident details and hashes; avoid secrets in support logs.

## Current limitations
The 0.1 candidates do not have a general migration runner, automatic updater, atomic CAS or public settings-reader SDK. An automated candidate-to-candidate ZIP rollback exercise is configured in the Phase 05 matrix and requires a passing result. A Redis persistent object-cache integration job is configured and also requires a passing result before release. Validate the actual cache backend used by your own host. This is a runbook, not evidence that every scenario passed.

API 1.4.0 adds numeric values and advanced field types. Upgrade the framework before enabling consumer definitions that require this API. A framework downgrade alone cannot reverse a consumer migration or numeric document. Back up the database, negotiate the API and use explicit consumer migrations; restore matching consumer code and data if rolling back. See [advanced fields](../phase-07-3-1.md).

API 1.5.0 list documents/new schemas are not readable by earlier runtimes. Upgrade framework before activating negotiated consumers, and back up matching data/code before type changes. File rollback alone does not reverse consumer migration; restore matching data or perform explicitly reviewed maintenance. See [extended fields](../phase-07-3-2.md).

API 1.6.0 requires compatible media consumer code and data. A file rollback does not revert consumer migrations, and old runtimes cannot decode new media schemas/list data. Back up, negotiate API, restore matching data/code if needed. No cascading media deletion.
