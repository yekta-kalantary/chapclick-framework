<?php

declare(strict_types=1);

namespace Chapclick\Layouts;

use Chapclick\Contracts\NodeDefinition;

final class Section implements NodeDefinition
{
    /** @var list<mixed> */
    private array $children = [];

    private function __construct(private readonly string $label)
    {
    }

    public static function make(string $label): self
    {
        return new self($label);
    }

    /** @param list<mixed> $children */
    public function schema(array $children): self
    {
        $this->children = $children;
        return $this;
    }

    public function toNode(): array
    {
        return ['type' => 'section', 'label' => $this->label, 'children' => $this->children];
    }
}
