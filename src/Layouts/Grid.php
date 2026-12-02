<?php

declare(strict_types=1);

namespace Chapclick\Layouts;

use Chapclick\Contracts\NodeDefinition;

final class Grid implements NodeDefinition
{
    /** @var list<mixed> */
    private array $children = [];

    private function __construct(private readonly int $columns)
    {
    }

    public static function make(int $columns): self
    {
        return new self($columns);
    }

    /** @param list<mixed> $children */
    public function schema(array $children): self
    {
        $this->children = $children;
        return $this;
    }

    public function toNode(): array
    {
        return ['type' => 'grid', 'columns' => $this->columns, 'children' => $this->children];
    }
}
