# Storage contract (draft 1)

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
