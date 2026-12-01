<?php

declare(strict_types=1);

namespace Chapclick\Contracts;

interface Runtime
{
    public function apiVersion(): string;

    /**
     * Check an inclusive minimum and exclusive maximum API version.
     */
    public function supportsApi(string $minInclusive, string $maxExclusive): bool;

    public function registerModule(string $id, PageDefinition ...$pages): void;

    public function hasModule(string $id): bool;
}
