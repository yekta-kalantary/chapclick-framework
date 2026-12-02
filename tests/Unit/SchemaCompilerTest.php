<?php

declare(strict_types=1);

namespace Chapclick\Tests\Unit;

use Chapclick\Admin\Page;
use Chapclick\Contracts\RegistrationException;
use Chapclick\Core\ModuleRegistry;
use Chapclick\Fields\Select;
use Chapclick\Fields\TextInput;
use Chapclick\Fields\Toggle;
use Chapclick\Fields\Textarea;
use Chapclick\Layouts\Grid;
use Chapclick\Layouts\Section;
use Chapclick\Schema\Compiler;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class SchemaCompilerTest extends TestCase
{
    /** @return array<string, mixed> */
    private static function fixture(): array
    {
        $json = file_get_contents(dirname(__DIR__) . '/Fixtures/schema-v1.json');
        self::assertIsString($json);
        return json_decode($json, true, 64, JSON_THROW_ON_ERROR);
    }

    public function testCompilerMatchesSharedFixture(): void
    {
        $fixture = self::fixture();
        self::assertEquals($fixture['compiled']['nodes'], (new Compiler())->compile($fixture['input']));
    }

    public function testFluentBuildersCreateImmutableSnapshot(): void
    {
        $field = TextInput::make('site_name')->label('Site name')->required()->maxLength(5)->default('ایران');
        $page = Page::make('settings')->title('Fixture')->capability('manage_options')->settingsVersion(1)
            ->schema([
                Section::make('General')->schema([
                    Grid::make(2)->schema([$field, Toggle::make('enabled')->label('Enabled')->default(true)]),
                    Select::make('mode')->label('Mode')->options(['basic' => 'Basic', 'advanced' => 'Advanced'])
                        ->default('basic')->visibleWhen('enabled', true),
                    Textarea::make('description')->label('Description')->visibleWhen('mode', 'advanced'),
                ]),
            ]);
        $registry = new ModuleRegistry();
        $registry->open();
        $registry->register('fixture', $page);
        $field->label('Mutated')->default('Other');
        $page->title('Mutated')->schema([]);
        $registry->freeze();
        self::assertEquals(self::fixture()['compiled'], $registry->pages()[0]->schema());
    }

    #[DataProvider('invalidSchemas')]
    public function testRejectsInvalidSchema(string $reason, array $nodes): void
    {
        $this->expectException(RegistrationException::class);
        $this->expectExceptionMessage($reason);
        (new Compiler())->compile($nodes);
    }

    public static function invalidSchemas(): iterable
    {
        foreach (self::fixture()['invalid'] as $fixture) {
            yield $fixture['reason'] => [$fixture['reason'], $fixture['nodes']];
        }
    }

    public function testMissingRequiredValueAllowedAsInitialStateButExplicitBlankRejected(): void
    {
        $compiler = new Compiler();
        self::assertSame('', $compiler->compile([TextInput::make('name')->required()])[0]['default']);
        self::assertNull($compiler->compile([Select::make('mode')->required()->options(['x' => 'X'])])[0]['default']);
        $this->expectExceptionMessage('invalid_default');
        $compiler->compile([TextInput::make('name')->required()->default(' ')]);
    }

    public function testRecursiveLayoutIsBounded(): void
    {
        $layout = Section::make('Cycle');
        $layout->schema([$layout]);
        $this->expectException(RegistrationException::class);
        $this->expectExceptionMessage('invalid_schema_nodes');
        (new Compiler())->compile([$layout]);
    }

    public function testFieldLimitIsEnforced(): void
    {
        $nodes = [];
        for ($i = 0; $i < 201; $i++) {
            $nodes[] = Toggle::make('field_' . $i);
        }
        $this->expectExceptionMessage('schema_too_large');
        (new Compiler())->compile($nodes);
    }
}
