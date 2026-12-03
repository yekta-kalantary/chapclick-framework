<?php

declare(strict_types=1);

namespace Chapclick\Tests\Unit;

use Chapclick\Contracts\RegistrationException;
use Chapclick\Contracts\SettingsReadException;
use Chapclick\Contracts\SettingsSnapshot;
use Chapclick\Fields\MultiSelect;
use Chapclick\Fields\ColorPicker;
use Chapclick\Fields\DatePicker;
use Chapclick\Fields\TimePicker;
use Chapclick\Fields\Slider;
use Chapclick\Schema\Compiler;
use Chapclick\Schema\ExtendedRules;
use Chapclick\Settings\SettingsException;
use Chapclick\Settings\ValueValidator;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class ExtendedFieldsTest extends TestCase
{
    private static function fixture(): array
    {
        return json_decode(file_get_contents(dirname(__DIR__) . '/Fixtures/extended-fields-v1.json'), true, 64, JSON_THROW_ON_ERROR);
    }

    public function testCompilerAndFluentBuilders(): void
    {
        $fixture = self::fixture();
        self::assertEquals($fixture['compiled']['nodes'], (new Compiler())->compile($fixture['input']));
        $nodes = (new Compiler())->compile([
            MultiSelect::make('tags')->options(['php' => 'PHP', 'react' => 'React'])->minItems(1)->default(['react', 'php']),
            ColorPicker::make('color')->palette(['#aabbcc'])->default('#aabbcc'),
            DatePicker::make('date')->min('2024-01-01')->max('2024-12-31')->default('2024-02-29'),
            TimePicker::make('time')->min('09:00')->max('17:00')->default('12:30'),
            Slider::make('slider')->min(-1)->max(1)->step(0.25)->default(0.0),
        ]);
        self::assertSame(['php', 'react'], $nodes[0]['default']);
        self::assertTrue($nodes[0]['required']);
        self::assertSame('#AABBCC', $nodes[1]['default']);
        self::assertSame(['#AABBCC'], $nodes[1]['palette']);
        self::assertSame(0, $nodes[4]['default']);
        self::assertSame(0, (new Compiler())->compile([Slider::make('default_slider')])[0]['default']);
    }

    public static function values(): iterable
    {
        // Decode without associative objects to preserve JSON object/list distinction.
        $fixture = json_decode(file_get_contents(dirname(__DIR__) . '/Fixtures/extended-fields-v1.json'), false, 64, JSON_THROW_ON_ERROR);
        foreach ($fixture->values as $i => $value) {
            yield $i => [(array) $value];
        }
    }

    #[DataProvider('values')]
    public function testSharedValueContract(array $sample): void
    {
        $fields = array_column((new Compiler())->compile(self::fixture()['input']), null, 'name');
        $field = $fields[$sample['field']];
        $validator = new ValueValidator(static fn (string $value, bool $multiline): string => $value);
        foreach ([false, $field['required']] as $required) {
            $expected = $sample['normalized'];
            if ($required && $expected === '' && $sample['field'] === 'date') {
                $expected = null;
            }
            if ($required && $expected === [] && $sample['field'] === 'tags') {
                $expected = null;
            }
            try {
                $normalized = $validator->normalize($field, $sample['value'], $required);
                self::assertNotNull($expected, 'Invalid value accepted.');
                self::assertSame($expected, $normalized);
            } catch (SettingsException) {
                self::assertNull($expected, 'Valid value rejected.');
            }
        }
    }

    public static function invalidSchemas(): iterable
    {
        foreach (self::fixture()['invalid'] as $i => $case) {
            yield $i => [$case['reason'], $case['nodes']];
        }
    }

    #[DataProvider('invalidSchemas')]
    public function testRejectsMalformedSchema(string $reason, array $nodes): void
    {
        $this->expectException(RegistrationException::class);
        $this->expectExceptionMessage($reason);
        (new Compiler())->compile($nodes);
    }

    public function testListBoundsAndTypedSnapshot(): void
    {
        self::assertFalse(ExtendedRules::stringList(array_fill(0, 501, 'x')));
        self::assertFalse(ExtendedRules::stringList([str_repeat('x', 257)]));
        self::assertFalse(ExtendedRules::stringList(["\xFF"]));
        self::assertFalse(ExtendedRules::stringList([1 => 'php']));
        self::assertTrue(ExtendedRules::stringList(['0', '01', '1']));
        $snapshot = new SettingsSnapshot('fixture', 'settings', 1, ['tags' => ['php'], 'color' => '#2563EB']);
        $copy = $snapshot->getStringList('tags');
        $copy[] = 'react';
        self::assertSame(['php'], $snapshot->getStringList('tags'));
        $this->expectException(SettingsReadException::class);
        $snapshot->getStringList('color');
    }
}
