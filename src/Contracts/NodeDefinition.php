<?php

declare(strict_types=1);

namespace Chapclick\Contracts;

interface NodeDefinition
{
    /** @return array<string, mixed> */
    public function toNode(): array;
}
