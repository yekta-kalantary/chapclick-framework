<?php

// Test-only fixture; no automatic migration on boot.
use Chapclick\Admin\Page;
use Chapclick\Contracts\MigrationRuntime;
use Chapclick\Contracts\MigrationStep;
use Chapclick\Fields\TextInput;
use Chapclick\Fields\Toggle;

add_action('chapclick/register', static function ($runtime): void {
    if (! $runtime instanceof MigrationRuntime || ! $runtime->supportsApi('1.3.0', '2.0.0')) {
        return;
    }
    $runtime->registerModule('migration-fixture', Page::make('settings')
        ->title('Migration fixture')->capability('manage_options')->settingsVersion(3)
        ->schema([TextInput::make('name')->required(), Toggle::make('enabled')->default(false)])
        ->migrations(
            new MigrationStep(1, static fn (array $old): array => ['name' => $old['legacy']]),
            new MigrationStep(2, static fn (array $old): array => $old + ['enabled' => false])
        ));
});
