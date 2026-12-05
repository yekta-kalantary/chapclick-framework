# Consumer quickstart

ChapClick is installed once as a shared WordPress plugin. Do not copy its vendor directory into each consumer. The install ZIP includes the built frontend and production autoload; Composer and npm are required only to build the framework source.

1. Install a complete, verified ChapClick ZIP on a disposable PHP 8.3+/WP 6.9+ site, then activate it.
2. Install the example plugin under wp-content/plugins, or use the following registration pattern in your own plugin. Keep module IDs globally unique among active consumers. Register all pages in a single call, before init dispatches the registration hook.
3. Open the registered menu as a user with the declared capability. Test invalid data, save/reload and two consumers with the same page ID.
4. Deactivate the consumer first, then ChapClick. Reinstalling must not delete existing consumer settings.

~~~php
<?php
/**
 * Plugin Name: Example Settings
 * Requires PHP: 8.3
 * Requires at least: 6.9
 * Requires Plugins: chapclick-framework
 * Text Domain: example-settings
 */
use Chapclick\Admin\Page;
use Chapclick\Contracts\Runtime;
use Chapclick\Contracts\RegistrationException;
use Chapclick\Fields\TextInput;
use Chapclick\Fields\Toggle;

if (! defined('ABSPATH')) {
    exit;
}

add_action('chapclick/register', static function ($runtime): void {
    if (! $runtime instanceof Runtime || ! is_callable([$runtime, 'supportsApi'])
        || ! $runtime->supportsApi('1.1.0', '2.0.0')) {
        return;
    }
    try {
        $runtime->registerModule(
            'example-settings',
            Page::make('general')
                ->title(__('Example settings', 'example-settings'))
                ->capability('manage_options')
                ->settingsVersion(1)
                ->schema([
                    TextInput::make('name')->label(__('Name', 'example-settings'))
                        ->required()->maxLength(120),
                    Toggle::make('enabled')->label(__('Enabled', 'example-settings'))->default(false),
                ])
        );
    } catch (RegistrationException) {
        // Leave dependent functionality disabled. Do not expose exception internals.
    }
});
~~~

For actionable missing/incompatible dependency notices and graceful operation, copy the complete tested pattern from [demo plugin](../../examples/chapclick-demo-plugin/chapclick-demo-plugin.php), not just the abbreviated registration example. Themes use the same hook in functions.php; there is no native theme Requires Plugins header. A slug dependency is not version negotiation. Do not auto-download dependencies or assume a WordPress.org listing exists.

## Boundaries

- Only documented builders and contracts are supported. No external renderer registration, no raw HTML, no network settings or passwords.
- Authorization uses the page's explicit WordPress capability. REST cookie requests need a core wp_rest nonce; use the built-in admin form rather than custom AJAX. See [REST contract](../contracts/rest.md).
- For the expansion candidate (API 1.2.0), use [SettingsRuntime and typed snapshots](../contracts/settings-reader.md) after chapclick/ready, with a safe disabled fallback. The original 0.1.0 candidate does not include that API. Do not depend on internal services or guess option keys. Do not expose trusted PHP reads directly to untrusted callers. The persisted format is documented for recovery/audit, not a supported write interface.
- For site-local multisite, register in a fresh request on the current site; do not reuse another site's runtime after switch_to_blog(). Do not use shared network options.
- Add optional fields with defaults only when the schema's compatibility policy permits. Increment settingsVersion for incompatible changes; the current framework blocks mismatches rather than migrating automatically. See [storage contract](../contracts/storage.md).

No public release exists until the release gates are approved.

## API 1.4.0 advanced fields

Inside an API-negotiated registration callback (supportsApi('1.4.0', '2.0.0')), add 

```php
\Chapclick\Fields\Number::make('quantity')->label('Quantity')->min(0)->max(100)->step(1)->default(0),
\Chapclick\Fields\Email::make('contact')->label('Contact email'),
\Chapclick\Fields\Url::make('website')->label('Website'),
\Chapclick\Fields\Radio::make('mode')->options(['basic' => 'Basic', 'advanced' => 'Advanced'])->default('basic'),
\Chapclick\Fields\Checkbox::make('enabled')->default(false),
```

Read numeric values with SettingsSnapshot::getNumber/getNullableNumber. Localize consumer labels; see [advanced fields](../phase-07-3-1.md) for precise validation, compatibility and migration rules.

## API 1.5.0 extended fields

Inside an API-negotiated registration callback (supportsApi('1.5.0', '2.0.0')):

```php
\Chapclick\Fields\MultiSelect::make('technologies')->options(['php' => 'PHP', 'react' => 'React'])->minItems(1)->maxItems(2)->default(['php']),
\Chapclick\Fields\ColorPicker::make('primary_color')->palette(['#2563EB', '#000000'])->default('#2563EB'),
\Chapclick\Fields\DatePicker::make('start_date')->min('2026-01-01')->max('2027-12-31'),
\Chapclick\Fields\TimePicker::make('opening_time')->default('09:00'),
\Chapclick\Fields\Slider::make('opacity')->min(0)->max(100)->step(5)->default(50),
```

Read selections with getStringList(), dates/times/colors with getString(), sliders with getNumber(). See [extended fields](../phase-07-3-2.md) for canonical semantics and migration rules.

## API 1.6.0 media fields

Inside an API-negotiated registration callback:

```php
\Chapclick\Fields\Image::make('hero')->mimeTypes(['image/png', 'image/jpeg']),
\Chapclick\Fields\File::make('document')->mimeTypes(['application/pdf']),
\Chapclick\Fields\Gallery::make('gallery')->minItems(1)->maxItems(5),
```

Read with getAttachmentId()/getAttachmentIds(). Validate actual attachment/access at use; snapshot stores references only. See [media fields](../phase-07-3-3.md) for precise policy and lifecycle limitations.
