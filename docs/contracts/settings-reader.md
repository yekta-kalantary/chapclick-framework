# Public PHP settings reader — API 1.2.0 (candidate)

## Contract

~~~php
namespace Chapclick\Contracts;

interface SettingsRuntime extends Runtime
{
    /** @throws SettingsReadException */
    public function settings(string $module, string $page): SettingsSnapshot;
}
~~~

The existing Runtime interface is unchanged; the actual framework runtime implements SettingsRuntime. Consumers negotiate the inclusive minimum 1.2.0 and exclusive maximum 2.0.0, check instanceof SettingsRuntime, register their module via chapclick/register, and read in chapclick/ready or later. Capture the runtime in a request-local callback, not a persisted/global cross-site object. Earlier API 1.0/1.1 consumers still register as before. No new global facade, hook, REST route or public write method.

SettingsSnapshot is a final readonly class. Its public properties are module, page, settingsVersion. Methods:
- all(): array — copy of all declared field values (string, bool, or null).
- has(string $field): bool — whether the field exists, including null.
- get(string $field): string|bool|int|float|null (API 1.4.0; earlier API returns string|bool|null) — exact canonical value, unknown field throws.
- getString(string $field): string; getBoolean(string $field): bool; getNullableString(string $field): ?string — strict getters without coercion.

Each call reads the current canonical document through the native site-local Options API, applying normalized defaults only to absent keys. No extra framework cache; existing WordPress object cache semantics apply. Snapshots are point-in-time immutable values, not live handles; read again after writes. Required fields can be blank before their first valid save. Hidden values remain readable; visibility is an editing rule, not confidentiality. Null and false are distinct from missing. No arbitrary option keys or raw document access.

## Access boundary

This API is **only for trusted installed PHP**, not a user-facing permission API. It intentionally does not require a current administrator or REST nonce so business logic can run in frontend, cron and WP-CLI contexts. Trusted plugins can already call native Options API; module/page lookup isolates identities, not malicious plugins. Use literal/consumer-owned IDs. Do not expose this reader via AJAX, shortcodes, REST or other untrusted input without an explicit consumer authorization/projection policy. Escape values when rendering; sanitization is not output escaping. No secret fields or secrets storage.

Admin/REST reads and writes still enforce current user and registered capability; the canonical read implementation is shared, but access guard differs by call path. The reader performs no write or migration. No public raw store, custom adapter, or privileged REST path is exposed.

The registry must be frozen and bound to the current bootstrap site. A read before ready or after switch_to_blog() fails; restore the original site or use a new site-specific request. Guard is checked before/after option access and before returning canonical values. Already-returned snapshots are not revocable and must not be reused across site contexts. This is not a sandbox against trusted PHP hooks that switch and restore context within a single call.

## Stable error reasons

SettingsReadException has public readonly reason, equal to its message. It carries no option key, raw values, or nested internal exception. Expected codes:

| Reason | Meaning |
|---|---|
| not_ready | Registry not frozen |
| site_mismatch | Current site differs from bootstrap site |
| not_found | Module or page not registered |
| unknown_field | Getter requested a field absent from the snapshot |
| type_mismatch | Strict getter incompatible with the stored/default value |
| migration_required | Stored version differs, or stored fields unknown to schema |
| storage_failed | Malformed option or noncanonical/invalid value |

No fallback on error, no automatic repair; the consumer chooses a safe disabled/maintenance behavior. Exceptions from unrelated WordPress/plugin hooks remain outside the expected error contract. No sensitive value logging.

## Usage

~~~php
use Chapclick\Contracts\SettingsRuntime;
use Chapclick\Contracts\SettingsReadException;

add_action('chapclick/ready', static function ($runtime): void {
    if (! $runtime instanceof SettingsRuntime || ! $runtime->supportsApi('1.2.0', '2.0.0')) {
        return;
    }
    // Register the consumer's module on chapclick/register first.
    add_filter('example-plugin/enabled', static function (bool $enabled) use ($runtime): bool {
        try {
            return $runtime->settings('example-settings', 'general')->getBoolean('enabled');
        } catch (SettingsReadException $e) {
            return false; // fail closed; handle diagnostics without leaking values
        }
    });
});
~~~

The caller's fallback when the filter is not installed must also be false. The demo plugin implements the same pattern while retaining compatibility with older admin-only runtimes.

See ADR 0010 and the Phase 07.1 acceptance gates. WordPress references: https://developer.wordpress.org/reference/functions/get_option/ ; https://developer.wordpress.org/reference/functions/switch_to_blog/ ; https://developer.wordpress.org/rest-api/using-the-rest-api/authentication/ .

API 1.4.0 adds getNumber(string $field): int|float and getNullableNumber(string $field): int|float|null. Non-numeric types throw type_mismatch, unknown fields throw unknown_field. Integral values canonicalize to int; earlier typed getters remain strict. See [advanced fields](../phase-07-3-1.md).

API 1.5.0 extends get()/all() with list<string>. getStringList(string $field): array returns the bounded flat list by value, type_mismatch for other values; existing getters unchanged. See [extended fields](../phase-07-3-2.md).

API 1.6.0 getAttachmentId/getAttachmentIds check structural ID types, not attachment existence or permission. Snapshot read remains site-scoped and nonmutating; no URLs or metadata returned. Consumers revalidate at use. get()/all() can return list<int>.
