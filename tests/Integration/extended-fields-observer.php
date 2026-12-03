<?php

use Chapclick\Admin\Page;
use Chapclick\Contracts\MigrationRuntime;
use Chapclick\Contracts\MigrationStep;
use Chapclick\Fields\MultiSelect;
use Chapclick\Fields\ColorPicker;
use Chapclick\Fields\DatePicker;
use Chapclick\Fields\TimePicker;
use Chapclick\Fields\Slider;
use Chapclick\Fields\Toggle;

add_action('chapclick/register', static function ($runtime): void {
    if (! $runtime instanceof MigrationRuntime || ! $runtime->supportsApi('1.5.0', '2.0.0')) {
        return;
    }
    $runtime->registerModule('extended-fields-fixture', Page::make('settings')->title('Extended fields')
        ->capability('manage_options')->settingsVersion(2)->schema([
            Toggle::make('enabled')->label('Enable technologies')->default(true),
            MultiSelect::make('tags')->label('Technologies')->options(['php' => 'PHP', 'react' => 'React', 'wp' => 'WordPress'])
                ->minItems(1)->maxItems(2)->default(['php'])->visibleWhen('enabled', true),
            ColorPicker::make('color')->label('Color')->palette(['#2563EB', '#000000'])->default('#2563EB'),
            DatePicker::make('date')->label('Start date')->min('2024-01-01')->max('2028-12-31'),
            TimePicker::make('time')->label('Opening time')->min('09:00')->max('17:30')->default('09:30'),
            Slider::make('opacity')->label('Opacity')->min(0)->max(100)->step(5)->default(50),
        ])->migrations(new MigrationStep(1, static fn (array $old): array => [
            'enabled' => true, 'tags' => [$old['legacy_tag']], 'color' => '#2563EB',
            'date' => '', 'time' => '09:30', 'opacity' => 50,
        ])));
});
