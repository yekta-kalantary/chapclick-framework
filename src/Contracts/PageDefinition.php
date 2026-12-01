<?php

declare(strict_types=1);

namespace Chapclick\Contracts;

interface PageDefinition
{
    public function id(): string;

    public function getCapability(): string;

    public function getSettingsVersion(): int;

    /** @return array<string, mixed> */
    public function toSchema(): array;
}
