<?php

declare(strict_types=1);

namespace Chapclick\Admin;

use Chapclick\Contracts\MigratablePageDefinition;
use Chapclick\Contracts\MigrationStep;

/**
 * Public mutable builder. Registration captures a validated snapshot.
 */
final class Page implements MigratablePageDefinition
{
    private string $title = '';
    private string $capability = '';
    private int $settingsVersion = 0;

    /** @var list<mixed> */
    private array $nodes = [];

    /** @var list<MigrationStep> */
    private array $migrations = [];

    public function migrations(MigrationStep ...$steps): self
    {
        $this->migrations = $steps;
        return $this;
    }

    /** @return list<MigrationStep> */
    public function migrationSteps(): array
    {
        return $this->migrations;
    }

    private function __construct(private readonly string $id)
    {
    }

    public static function make(string $id): self
    {
        return new self($id);
    }

    public function title(string $title): self
    {
        $this->title = $title;
        return $this;
    }

    public function capability(string $capability): self
    {
        $this->capability = $capability;
        return $this;
    }

    public function settingsVersion(int $version): self
    {
        $this->settingsVersion = $version;
        return $this;
    }

    /** @param list<mixed> $nodes */
    public function schema(array $nodes): self
    {
        $this->nodes = $nodes;
        return $this;
    }

    public function id(): string
    {
        return $this->id;
    }

    public function getCapability(): string
    {
        return $this->capability;
    }

    public function getSettingsVersion(): int
    {
        return $this->settingsVersion;
    }

    public function toSchema(): array
    {
        return [
            'schemaVersion' => 1,
            'settingsVersion' => $this->settingsVersion,
            'page' => $this->id,
            'title' => $this->title,
            'nodes' => $this->nodes,
        ];
    }
}
