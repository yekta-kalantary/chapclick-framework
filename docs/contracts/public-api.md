# Public PHP API contract (draft 3 — Schema candidate)

The Runtime, PageDefinition, RegistrationException, Page builder and built-in field/layout builders are implemented in the Phase 03 candidate; no release exists. The getter signature correction is recorded in ADR 0007. API contract version `1.2.0` in the expansion candidate is separate from product version `0.2.0-alpha.1`; the original 0.1.0 candidate retains API 1.1.0. Pre-1.0 product may refine draft contracts; publish changes and consumer migrations.

## Consumer registration

Consumers use composition, never extend the runtime singleton or internal WordPress adapters. Register at file load (plugin entry or theme functions), without resolving Chapclick classes until the registration callback runs. Required framework absence must not break consumer boot. Consumer-specific feature code is loaded only after compatibility is established.

```php
<?php
/**
 * Plugin Name: ChapClick Demo
 * Requires at least: 6.9
 * Requires PHP: 8.3
 * Requires Plugins: chapclick-framework
 */
use Chapclick\Contracts\Runtime;
use Chapclick\Admin\Page;
use Chapclick\Fields\TextInput;
use Chapclick\Fields\Toggle;

add_action('chapclick/register', static function ($runtime): void {
    if (! $runtime instanceof Runtime || ! is_callable([$runtime, 'supportsApi'])
        || ! $runtime->supportsApi('1.1.0', '2.0.0')) {
        return;
    }
    try {
        $runtime->registerModule(
            'demo-plugin',
            Page::make('settings')
            ->title(__('Demo settings', 'demo-plugin'))
            ->capability('manage_options')
            ->settingsVersion(1)
            ->schema([
                TextInput::make('site_name')->label(__('Site name', 'demo-plugin'))
                    ->required()->maxLength(120),
                Toggle::make('enabled')->label(__('Enabled', 'demo-plugin'))->default(true),
            ])
        );
    } catch (\Chapclick\Contracts\RegistrationException $e) {
        // Consumer may log a sanitized diagnostic; do not expose details to users.
    }
});
```

`registerModule` is atomic per call. Register all pages for a module in one call; repeated module IDs are rejected, not merged. Registration is permitted only while `chapclick/register` is being dispatched. The compiler accepts built-in field/layout builders and equivalent declarative arrays; explicit title, capability and positive settingsVersion are mandatory. Builders are mutable before registration; registry copies/freezes validated definitions to prevent later mutation. Public facade exposes read-only API version and status for diagnostics, not the DI container.

```php
namespace Chapclick\Contracts;

interface Runtime
{
    public function apiVersion(): string;
    public function supportsApi(string $minInclusive, string $maxExclusive): bool;
    public function registerModule(string $id, PageDefinition ...$pages): void;
    public function hasModule(string $id): bool;
}

interface PageDefinition
{
    public function id(): string;
    public function getCapability(): string;
    public function getSettingsVersion(): int;
    public function toSchema(): array;
}
```

`Page::make(string $id): self`, `title(string $title): self`, `capability(string $capability): self`, `settingsVersion(int $version): self`, `schema(array $nodes): self`. Page implements PageDefinition; IDs are ASCII lowercase `[a-z][a-z0-9-]{0,47}`. Field names `[a-z][a-z0-9_]{0,63}`. Unique fields per page, including across layouts. Module ID and page ID form identity; consumers should select vendor-prefixed IDs. No implicit default capability; missing capability is an error. For MVP capability applies to both read and write. Settings pages cannot register raw REST callbacks or arbitrary storage keys.

### Hook and errors

- `chapclick/register`: passes one Runtime instance, fires once on init priority 10. Attach before init; do not register other consumers inside callbacks. Use standard WordPress action dispatch; it does not catch individual callback exceptions. Consumers must catch documented registration exceptions as shown above. The framework rejects invalid registrations atomically and records safe diagnostics. Exceptions from unrelated consumer code are outside this isolation boundary.
- `chapclick/ready`: notification after successful freeze (init 20), passes the Runtime, not a registration hook.
- `RegistrationException`: duplicate/invalid identifiers, unsupported schema, late registration. `CompatibilityException`: version incompatibility (if callers use an asserting helper in future). Failure never overwrites another module.
- Consumers can check `did_action('chapclick/ready')` and module registration status at later init priority to display an administrator-only missing/incompatible notice. Use the documented `Runtime::hasModule(string $id): bool` query when a Runtime reference is available. Do not rely solely on class_exists.

`Requires Plugins` uses slugs and does not guarantee version or load order. Consumers distributed outside WordPress.org must offer a trusted manual installation path. Themes use runtime guard and notices; no native dependency header assumed. Do not auto-download dependencies.

## Extension contract boundary

MVP: built-in fields only, consumers compose public builders. Later SDK: `FieldTypeDefinition` supplies a unique `vendor:type`, server normalizer/validator and schema descriptor; matching browser renderer uses a versioned registration API. Only locally installed trusted plugin assets may register. No user-supplied JavaScript, PHP callbacks in serialized JSON, global mutable renderer overrides, or remote script loading. Freeze extension registry before schema compilation. Public extension ABI is deferred until React dependency and loading-order spikes pass; do not implement a speculative npm SDK in 0.1.

## Phase 03 schema builders

- `Chapclick\\Fields\\TextInput::make(name)`, `Textarea::make(name)`: label, description, required(bool=true), maxLength(int), default(string), visibleWhen(field, value).
- `Toggle::make(name)`: label, description, default(bool), visibleWhen; false is valid.
- `Select::make(name)`: label, description, options(array of value => label), required, default(?string), visibleWhen. Numeric PHP keys are converted to strings; empty option keys are not permitted.
- `Chapclick\\Layouts\\Section::make(label)` and `Grid::make(columns)`: schema(array of nodes).

The public PageDefinition::toSchema() is a definition tree accepted by the registry (may contain NodeDefinition builders), not the browser wire projection. The compiler snapshots scalar-only data, bounds nested definitions, and rejects invalid definitions atomically. NodeDefinition is a composition contract, not an external field-renderer SDK: unsupported types/keys are rejected. Consumers using new builders must check API range 1.1.0–<2.0.0. Empty pages and existing API 1.0-compatible consumers still work. Runtime version ranges use stable three-component versions. The Phase 04 candidate persists registered page values via internal REST and Options API. The public builder API remains compatible with 1.1.0. Phase 07.1 adds the optional SettingsRuntime interface and immutable read-only snapshots, negotiated at API 1.2.0. See [Public Settings Reader](settings-reader.md). The original Runtime interface is unchanged; no public write or custom store API.

## Phase 07.2
API 1.3.0 adds optional MigrationRuntime extends SettingsRuntime, MigrationStep and MigratablePageDefinition. Page::migrations registers steps. Existing interfaces remain unchanged. Explicit authorized execution only; see [migration contract](migrations.md).

## Phase 07.3.1

API 1.4.0 adds Number, Email, Url, Radio, Checkbox and SettingsSnapshot::getNumber/getNullableNumber. Field::visibleWhen additionally accepts int/float; existing string/bool/null conditions unchanged. Guard new consumers with supportsApi('1.4.0', '2.0.0'). No new Runtime interface, route or arbitrary writer. [Advanced fields](../phase-07-3-1.md).

API 1.5.0 adds MultiSelect, ColorPicker, DatePicker, TimePicker, Slider and SettingsSnapshot::getStringList(string): array (list<string>). Negotiate 1.5.0 before new definitions. See [extended fields](../phase-07-3-2.md).

API 1.6.0 adds Image, File, Gallery, SettingsSnapshot::getAttachmentId(string): ?int and getAttachmentIds(string): array (list<int>). Negotiate 1.6.0 before new definitions. See [media fields](../phase-07-3-3.md).
