# Settings migrations — public API 1.3.0 (candidate)

## Registration and execution

Migrations are opt-in, registered with their page; no execution on activation, init, read, REST request or upgrade. Existing Runtime, SettingsRuntime and PageDefinition remain unchanged. Page implements additive MigratablePageDefinition; Page::migrations(MigrationStep ...$steps) replaces the builder's pending list. The registry snapshots a contiguous suffix of at most 32 steps ending at the registered settingsVersion. Each step starts at an integer version >=1, below target, and transforms that version to the next. Duplicate/gapped/invalid steps reject the entire module registration. Empty steps are valid for unchanged pages. Definitions and callbacks are never serialized to the client.

Example: a consumer upgrading its existing registered page from 1 to 3:
~~~php
use Chapclick\Admin\Page;
use Chapclick\Contracts\MigrationRuntime;
use Chapclick\Contracts\MigrationStep;
use Chapclick\Fields\TextInput;
use Chapclick\Fields\Toggle;

add_action('chapclick/register', static function ($runtime): void {
    if (! $runtime instanceof MigrationRuntime || ! $runtime->supportsApi('1.3.0', '2.0.0')) {
        return;
    }
    // This is an example for a consumer that previously stored legacy at v1.
    $runtime->registerModule('example-plugin', Page::make('settings')
        ->title('Example settings')->capability('manage_options')->settingsVersion(3)
        ->schema([TextInput::make('name')->required(), Toggle::make('enabled')->default(false)])
        ->migrations(
            new MigrationStep(1, static fn (array $old): array => ['name' => $old['legacy']]),
            new MigrationStep(2, static fn (array $old): array => $old + ['enabled' => false])
        ));
});
~~~

Use the existing registration exception handling and safe fallback from the consumer quickstart. In explicit authorized maintenance code after chapclick/ready, capture the negotiated MigrationRuntime instance. Run $runtime->migrate('example-plugin', 'settings') for dry run (default). After reviewing the plan and backup, call $runtime->migrate('example-plugin', 'settings', false) to execute. Both require the registered page capability and a logged-in user, including WP-CLI with --user. Do not call migrate automatically inside a ready callback on every request. Do not expose to request-controlled identifiers or build a web endpoint without a separate nonce/authorization design.

MigrationResult exposes status (absent/current/planned/migrated), fromVersion (null for absent), targetVersion, steps and dryRun. No values. Absent options are never created; current documents are validated using read semantics; future versions never downgraded. Dry-run reruns the callbacks when committing; it is not an approval token or snapshot reservation.

## Validation and data preservation

Source shape checked by OptionStore; old schemas are not retained, so callbacks own semantic validation of old/intermediate versions. Each step must return a complete scalar array (string/bool/null; bounded int/float with API 1.4.0), valid field IDs, UTF-8, <=200 keys and <=250000 JSON bytes. Entire chain must exist before any callback runs. Every final declared field must be present; unknown fields, noncanonical values and invalid types/lengths/enum choices reject. Required is enforced for fields visible under the final document's equality rules; hidden values must still meet type and canonical constraints. Renames/removals/defaults must be explicit in callbacks. Framework never silently drops or sanitizes migrated values. Callbacks must be pure, deterministic, bounded and side-effect-free: dry run actually executes them. No sandbox prevents arbitrary installed PHP from performing writes or external actions.

All transforms happen before the only version-changing write. Errors before commit preserve original option barring external mutations. During commit, compare the fresh canonical source against the planned source under the lock; if different, reject conflict. A failure at/after update_option is commit_uncertain: inspect storage and backup before further action, never blindly retry or overwrite. No automatic rollback, multi-page atomicity, history or durable journal. A backup is required for irreversible transformations and downgrades.

## Concurrency

Normal OptionStore writes and migration replacements share a nonblocking MySQL named advisory lock keyed by database, site options table and registered option key. The lock is connection-scoped; GET_LOCK(...,0), IS_USED_LOCK/CONNECTION_ID and RELEASE_LOCK use prepared parameters. Reentrant writes rejected. Refresh option caches under lock before comparing/writing and during readback. Same-version normal saves retain last-writer-wins when not contending; contention returns existing REST storage_failed (500). Migration detects changed source or lock contention. Lock support is mandatory for writes in this alpha; fail closed when unavailable. Single-primary MySQL-compatible connection required; do not claim protection from direct SQL, older runtimes, unrelated plugins, replica lag, reconnect between check and write or hooks that switch sites. Stop concurrent requests/old workers during deployment and migration. No transactional CAS claim; lock guards cooperating writers only.

## Error reasons

not_ready, site_mismatch, not_found, forbidden, reentrant, storage_failed, downgrade_forbidden, missing_step, callback_failed, invalid_document, invalid_target, conflict, lock_busy, lock_lost, commit_uncertain. MigrationException::reason is machine-readable and contains no document values. Never log raw callbacks or settings. Restore original site before retry; no network-wide operation. An unsuccessful commit may already have written data, so inspect before retry.

References: https://developer.wordpress.org/reference/functions/add_option/ ; https://developer.wordpress.org/reference/functions/update_option/ ; https://dev.mysql.com/doc/refman/8.4/en/locking-functions.html .

API 1.4.0 permits bounded canonical numbers in migration documents. Integral values must be returned as int (not 1.0); noncanonical target numbers, invalid ranges/steps/addresses and string coercion fail before writes. Consumer owns type-change migrations; earlier runtimes cannot interpret new field types. See [advanced fields](../phase-07-3-1.md).

API 1.5.0 extends document shape to bounded flat lists of unique strings. Objects/nested arrays remain invalid_document; a list returned for scalar field is invalid_target. Final target order and HEX must be canonical; do not silently repair migration output. See [extended fields](../phase-07-3-2.md).

API 1.6.0 supports unique bounded list<int> and positive IDs, no mixed/nested lists. Final media target requires upload_files and valid current-site read/edit/MIME checks, including permission to clear; explicit dry run and commit. No automatic repair/delete.
