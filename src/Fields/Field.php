<?php

declare(strict_types=1);

namespace Chapclick\Fields;

use Chapclick\Contracts\NodeDefinition;

abstract class Field implements NodeDefinition
{
    /** @var array<string, mixed> */
    protected array $node;

    protected function __construct(string $type, string $name)
    {
        $this->node = ['type' => $type, 'name' => $name, 'label' => $name];
    }

    public function label(string $label): static
    {
        $this->node['label'] = $label;
        return $this;
    }

    public function description(string $description): static
    {
        $this->node['description'] = $description;
        return $this;
    }

    public function visibleWhen(string $field, string|bool|int|float|null $equals): static
    {
        $this->node['visibleWhen'] = ['field' => $field, 'equals' => $equals];
        return $this;
    }

    public function toNode(): array
    {
        return $this->node;
    }
}
