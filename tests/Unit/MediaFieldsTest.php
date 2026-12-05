<?php

declare(strict_types=1);

namespace Chapclick\Tests\Unit;

use Chapclick\Contracts\RegistrationException;
use Chapclick\Contracts\SettingsReadException;
use Chapclick\Contracts\SettingsSnapshot;
use Chapclick\Fields\Image;
use Chapclick\Fields\File;
use Chapclick\Fields\Gallery;
use Chapclick\Schema\Compiler;
use Chapclick\Schema\ExtendedRules;
use Chapclick\Schema\MediaRules;
use Chapclick\Settings\SettingsException;
use Chapclick\Settings\ValueValidator;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class MediaFieldsTest extends TestCase
{
    private static function fixture(): array
    {
        return json_decode(file_get_contents(dirname(__DIR__) . '/Fixtures/media-fields-v1.json'), true, 64, JSON_THROW_ON_ERROR);
    }

    public function testCompilerAndBuilders(): void
    {
        $fixture = self::fixture();
        self::assertEquals($fixture['compiled']['nodes'], (new Compiler())->compile($fixture['input']));
        $nodes = (new Compiler())->compile([
            Image::make('hero')->mimeTypes(['image/png'])->required(),
            File::make('document')->mimeTypes(['application/pdf']),
            Gallery::make('gallery')->minItems(2)->maxItems(3),
        ]);
        self::assertNull($nodes[0]['default']);
        self::assertSame(['application/pdf'], $nodes[1]['mimeTypes']);
        self::assertSame([], $nodes[2]['default']);
        self::assertTrue($nodes[2]['required']);
    }

    public static function values(): iterable
    {
        $fixture = json_decode(file_get_contents(dirname(__DIR__) . '/Fixtures/media-fields-v1.json'), false, 64, JSON_THROW_ON_ERROR);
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
        foreach ([false, $field['required']] as $i => $required) {
            $expected = $sample[$i === 0 ? 'canonical' : 'visible'];
            try {
                self::assertSame($sample['value'], $validator->normalize($field, $sample['value'], $required));
                self::assertTrue($expected);
            } catch (SettingsException) {
                self::assertFalse($expected);
            }
        }
    }

    public static function invalidSchemas(): iterable
    {
        foreach (self::fixture()['invalid'] as $i => $sample) {
            yield $i => [$sample['reason'], $sample['nodes']];
        }
    }

    #[DataProvider('invalidSchemas')]
    public function testMalformedSchema(string $reason, array $nodes): void
    {
        $this->expectException(RegistrationException::class);
        $this->expectExceptionMessage($reason);
        (new Compiler())->compile($nodes);
    }

    public function testAttachmentPolicyIsSeparateFromStructuralRead(): void
    {
        $field = (new Compiler())->compile([Image::make('hero')->mimeTypes(['image/png'])])[0];
        $calls = [];
        $validator = new ValueValidator(
            static fn (string $value, bool $multiline): string => $value,
            static function (array $mimes, array $ids) use (&$calls): bool {
                $calls[] = [$mimes, $ids];
                return $ids === [5];
            }
        );
        self::assertSame(99, $validator->normalize($field, 99, false));
        self::assertSame([], $calls);
        $validator->authorizeMediaChange($field, 5);
        self::assertSame([[['image/png'], [5]]], $calls);
        $this->expectExceptionMessage('attachment');
        $validator->authorizeMediaChange($field, 99);
    }

    public function testTypedSnapshotAndStorageShape(): void
    {
        self::assertTrue(ExtendedRules::shape(2147483647));
        self::assertTrue(ExtendedRules::shape([2, 1]));
        self::assertFalse(ExtendedRules::shape([2, '1']));
        self::assertFalse(ExtendedRules::shape([2, 2]));
        self::assertFalse(MediaRules::idList([2 => 1]));
        $snapshot = new SettingsSnapshot('fixture', 'settings', 1, ['hero' => 5, 'gallery' => [2, 1], 'empty' => null]);
        self::assertSame(5, $snapshot->getAttachmentId('hero'));
        self::assertNull($snapshot->getAttachmentId('empty'));
        $ids = $snapshot->getAttachmentIds('gallery');
        $ids[] = 9;
        self::assertSame([2, 1], $snapshot->getAttachmentIds('gallery'));
        $this->expectException(SettingsReadException::class);
        $snapshot->getStringList('gallery');
    }
}
