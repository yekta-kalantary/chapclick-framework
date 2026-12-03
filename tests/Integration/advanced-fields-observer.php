<?php

// Test-only, API-negotiated module so rollback to earlier runtimes remains safe.
use Chapclick\Admin\Page;
use Chapclick\Contracts\MigrationRuntime;
use Chapclick\Contracts\MigrationStep;
use Chapclick\Fields\Checkbox;
use Chapclick\Fields\Email;
use Chapclick\Fields\Number;
use Chapclick\Fields\Radio;
use Chapclick\Fields\TextInput;
use Chapclick\Fields\Url;

add_action('chapclick/register', static function ($runtime): void {
    if (! $runtime instanceof MigrationRuntime || ! $runtime->supportsApi('1.4.0', '2.0.0')) {
        return;
    }
    $runtime->registerModule('advanced-fields-fixture', Page::make('settings')->title('Advanced fields')
        ->capability('manage_options')->settingsVersion(2)->schema([
            Number::make('amount')->label('Amount')->min(-2)->max(10)->step(0.25)->default(0)->required(),
            Email::make('email')->label('Email')->required()->visibleWhen('enabled', true),
            Url::make('website')->label('Website'),
            Radio::make('mode')->label('Mode')->options(['basic' => 'Basic', 'advanced' => 'Advanced'])->default('basic')->required(),
            Checkbox::make('enabled')->label('Enabled')->default(false),
            Checkbox::make('accept')->label('Accept terms')->required(),
            TextInput::make('detail')->label('Detail')->visibleWhen('amount', 0.5),
        ])->migrations(new MigrationStep(1, static fn (array $old): array => [
            'amount' => 0.25,
            'email' => $old['legacy_email'],
            'website' => '',
            'mode' => 'basic',
            'enabled' => false,
            'accept' => true,
            'detail' => '',
        ])));
});
