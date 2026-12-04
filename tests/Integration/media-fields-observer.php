<?php

use Chapclick\Admin\Page;
use Chapclick\Contracts\MigrationRuntime;
use Chapclick\Contracts\MigrationStep;
use Chapclick\Fields\Image;
use Chapclick\Fields\File;
use Chapclick\Fields\Gallery;
use Chapclick\Fields\Toggle;
use Chapclick\Fields\TextInput;

add_action('chapclick/register', static function ($runtime): void {
    if (! $runtime instanceof MigrationRuntime || ! $runtime->supportsApi('1.6.0', '2.0.0')) {
        return;
    }
    $runtime->registerModule('media-fields-fixture', Page::make('settings')->title('Media fields')
        ->capability('manage_options')->settingsVersion(2)->schema([
            Toggle::make('enabled')->label('Enable gallery')->default(true),
            Image::make('hero')->label('Hero image')->mimeTypes(['image/png']),
            File::make('document')->label('Document')->mimeTypes(['text/plain']),
            Gallery::make('gallery')->label('Gallery')->mimeTypes(['image/png'])->maxItems(3)->visibleWhen('enabled', true),
            TextInput::make('note')->label('Note'),
        ])->migrations(new MigrationStep(1, static fn (array $old): array => [
            'enabled' => true, 'hero' => $old['legacy_id'], 'document' => null, 'gallery' => [], 'note' => '',
        ])));
});
