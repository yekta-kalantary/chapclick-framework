# Storage contract (draft 2 — Phase 04 candidate)

MVP stores one site-local option per module/page. Storage identity is derived solely from validated registered IDs, not user-supplied keys. Key: `chapclick_s_` + `sha256(module + ":" + page)` as lowercase hex. IDs exclude colon so identity encoding is unambiguous. PHP and tests use identical algorithm. Option value:

```json
{"settingsVersion":1,"values":{"site_name":"Example","enabled":true}}
```

Use native `get_option`, `add_option` / `update_option` with autoload disabled for new settings. Do not call direct SQL in MVP. Existing unchanged values may return false from update_option; treat canonical equality as successful no-op, not an error. Reread after write; if desired normalized value is not present, report a generic storage failure. This does not guarantee isolation from concurrent writes or arbitrary option filters; document behavior and test with persistent object cache. Do not claim transactional multi-resource writes or CAS.

## Application boundary

```php
namespace Chapclick\Contracts;

interface SettingsStore
{
    public function read(SettingsIdentity $id): ?SettingsDocument;
    public function write(SettingsIdentity $id, SettingsDocument $document): void;
}
```

`SettingsIdentity` and `SettingsDocument` are immutable value objects to be implemented; store is an internal extension seam in MVP, not a consumer-selectable adapter. `null` means absent only; malformed existing option raises storage error and is not overwritten. Settings application service owns authorization, defaults, validation and normalization, not adapter. Preserve unknown persisted fields to avoid data loss across schema transitions only through explicit migration; do not silently merge unknown fields on normal write.

## Evolution and ownership

- `settingsVersion` positive integer on each page. Missing document initializes in memory with defaults; first valid save persists version. GET does not write.
- If stored version differs from page definition, do not overwrite or automatically downgrade. Return migration-required status. MVP includes version guard but no general migration runner; a consumer migration API is a subsequent milestone. For 0.1 sample data stays at version 1.
- Changing persisted field name/type/removing a field requires a consumer-owned migration, tests, backup/rollback instructions. Adding optional fields can be handled by defaults only if compatibility policy explicitly permits it.
- Deactivate/reinstall preserves settings. Framework uninstall does not delete consumer-owned options. Consumer uninstall owns its data policy and may use a documented cleanup helper in a later release; never delete wildcard options from other consumers.
- Site-local scope only. Network settings, meta adapters and custom tables deferred. No passwords/secrets in MVP, no encryption claims.

## Implemented details
The interface and readonly identity/document objects reside in Chapclick\\Contracts; the adapter is internal and not a public extension API. update_option creates a missing option with autoload disabled. Canonical arrays sorted by key for equality, preserving false and null. Distinct sentinel detects absence; malformed existing values return storage_failed. Missing known keys receive normalized defaults in memory (additive fields allowed); unknown persisted keys or version mismatch require migration, never deletion. Noncanonical stored text is treated as storage failure, not silently resanitized. Canonical JSON values are bounded to 250,000 bytes in addition to the 256 KiB raw request limit. No-op skips writes, including autoload changes to previously existing options. Readback equality is not a transaction/CAS or protection against arbitrary WordPress option filters. See [Phase 04](../phase-04.md).

Phase 05 candidate: registry and settings authorization are scoped to the site that bootstrapped the runtime; switch_to_blog() does not confer access to a different site's registry. Stored values exceeding 200 fields or 250,000 canonical JSON bytes fail closed. See ADR 0008.

## Phase 07.1 reader
The public read-only SettingsRuntime API uses the same canonical reader as the administrative SettingsService. Trusted PHP reads do not depend on a current user capability; REST/admin reads and writes retain authorization. No additional cache, write, migration, option key or persisted format change. See [settings-reader contract](settings-reader.md) and ADR 0010.

## Phase 07.2 explicit migration
API 1.3.0 introduces explicit authorized version replacement; ordinary reads/writes never migrate. A named DB lock coordinates framework writes, refreshed source equality is required for migration, and readback is verified. No true transactional CAS or general rollback. See [migrations](migrations.md) for lock requirements and limits.

API 1.4.0 extends scalar values with bounded finite int/float. Same option key/document/version, explicit migration for existing field type changes, no coercion of numeric strings, exact stored canonical equality. Legacy documents of string/bool/null remain valid; older runtimes fail closed on new numeric data. See [advanced fields](../phase-07-3-1.md).

API 1.5.0 permits flat bounded unique string lists only, no recursive objects/arrays. Canonical schema order for selections; reject noncanonical persisted values. Existing option identity and shape unchanged. See [extended fields](../phase-07-3-2.md).

API 1.6.0 permits positive bounded integer lists (unique, ordered, <=100) and single attachment IDs up to 2147483647. No mixed/nested objects/lists. Numeric field bounds unchanged. No metadata or URL persisted. Stale IDs retained for explicit recovery; read does not resolve or delete media.
