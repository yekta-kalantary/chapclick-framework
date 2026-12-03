<?php

declare(strict_types=1);

namespace Chapclick\Tests\Unit;

use Chapclick\Contracts\RegistrationException;
use Chapclick\Contracts\SettingsReadException;
use Chapclick\Contracts\SettingsSnapshot;
use Chapclick\Fields\Checkbox;
use Chapclick\Fields\Email;
use Chapclick\Fields\Number;
use Chapclick\Fields\Radio;
use Chapclick\Fields\Url;
use Chapclick\Schema\Compiler;
use Chapclick\Settings\SettingsException;
use Chapclick\Settings\ValueValidator;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class AdvancedFieldsTest extends TestCase
{
    private static function fixture(): array
    {
        return json_decode(file_get_contents(dirname(__DIR__) . '/Fixtures/advanced-fields-v1.json'), true, 64, JSON_THROW_ON_ERROR);
    }

    public function testCompilerAndBuilders(): void
    {
        $fixture = self::fixture();
        self::assertEquals($fixture['compiled']['nodes'], (new Compiler())->compile($fixture['input']));
        $nodes = (new Compiler())->compile([
            Number::make('amount')->min(-2)->max(10)->step(0.25)->default(0.0)->required(),
            Checkbox::make('enabled')->default(false),
            Email::make('email')->visibleWhen('amount', 0.0),
            Url::make('website')->default('https://example.test'),
            Radio::make('mode')->options(['basic' => 'Basic'])->required(),
        ]);
        self::assertSame(0, $nodes[0]['default']);
        self::assertSame(0, $nodes[2]['visibleWhen']['equals']);
        self::assertFalse($nodes[1]['default']);
        self::assertNull($nodes[4]['default']);
    }

    public static function values(): iterable
    {
        foreach (self::fixture()['cases'] as $i => $case) {
            yield $case['field'] . '-' . $i => [$case];
        }
    }

    #[DataProvider('values')]
    public function testSharedValueContract(array $case): void
    {
        $fields = array_column((new Compiler())->compile(self::fixture()['input']), null, 'name');
        $field = $fields[$case['field']];
        $validator = new ValueValidator(static fn (string $value, bool $multiline): string => $value);
        foreach ([false, $field['required']] as $i => $required) {
            $expected = $i === 0 ? $case['canonical'] : $case['visible'];
            try {
                $normalized = $validator->normalize($field, $case['value'], $required);
                self::assertTrue($expected, 'Invalid value accepted.');
                self::assertSame($case['value'], $normalized);
            } catch (SettingsException) {
                self::assertFalse($expected, 'Valid value rejected.');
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
    public function testInvalidSchema(string $reason, array $nodes): void
    {
        // Canonical projection emits null for absent numeric constraints; raw definitions omit them.
        foreach ($nodes as &$node) {
            if ($node['type'] === 'number') {
                foreach (['min', 'max', 'step'] as $key) {
                    if ($node[$key] === null) {
                        unset($node[$key]);
                    }
                }
            }
        }
        unset($node);
        $this->expectException(RegistrationException::class);
        $this->expectExceptionMessage($reason);
        (new Compiler())->compile($nodes);
    }

    public function testNumericSnapshotAndNonFiniteDenial(): void
    {
        $field = (new Compiler())->compile([Number::make('amount')])[0];
        $validator = new ValueValidator(static fn (string $value, bool $multiline): string => $value);
        self::assertSame(0, $validator->normalize($field, -0.0, false));
        self::assertSame(1, $validator->normalize($field, 1.0, false));
        foreach ([INF, -INF, NAN, [], new \stdClass()] as $value) {
            try {
                $validator->normalize($field, $value, false);
                self::fail('Unsafe number accepted.');
            } catch (SettingsException $exception) {
                self::assertSame('type', $exception->reason);
            }
        }
        $snapshot = new SettingsSnapshot('fixture', 'settings', 1, ['amount' => 0.25, 'empty' => null, 'flag' => false]);
        self::assertSame(0.25, $snapshot->getNumber('amount'));
        self::assertNull($snapshot->getNullableNumber('empty'));
        $this->expectException(SettingsReadException::class);
        $snapshot->getNumber('flag');
    }

    public function testExplicitRequiredCheckboxDefaultMustBeTrue(): void
    {
        $this->expectExceptionMessage('invalid_default');
        (new Compiler())->compile([Checkbox::make('accept')->required()->default(false)]);
    }
}
