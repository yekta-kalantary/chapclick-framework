<?php

declare(strict_types=1);

namespace Chapclick\Core;

use Chapclick\Contracts\MigrationStep;

/** @internal */
final readonly class RegisteredPage
{
    /**
     * @param list<array<string, mixed>> $nodes
     * @param array<int, MigrationStep> $migrations
     */
    public function __construct(
        public string $module,
        public string $id,
        public string $title,
        public string $capability,
        public int $settingsVersion,
        public array $nodes = [],
        public array $migrations = [],
    ) {
    }

    /** @return array<string, mixed> */
    public function schema(): array
    {
        return [
            'schemaVersion' => 1,
            'settingsVersion' => $this->settingsVersion,
            'module' => $this->module,
            'page' => $this->id,
            'title' => $this->title,
            'nodes' => $this->nodes,
        ];
    }

    public function slug(): string
    {
        return 'chapclick-' . hash('sha256', $this->module . ':' . $this->id);
    }
}
