<?php

declare(strict_types=1);

namespace Chapclick\Core;

use Chapclick\Contracts\PageDefinition;
use Chapclick\Contracts\RegistrationException;
use Chapclick\Contracts\Runtime;

/** @internal */
final class FrameworkRuntime implements Runtime
{
    private const API_VERSION = '1.1.0';

    /** @var list<string> */
    private array $diagnostics = [];

    public function __construct(private readonly ModuleRegistry $registry)
    {
    }

    public function apiVersion(): string
    {
        return self::API_VERSION;
    }

    public function supportsApi(string $minInclusive, string $maxExclusive): bool
    {
        $pattern = '/\A(?:0|[1-9][0-9]*)\.(?:0|[1-9][0-9]*)\.(?:0|[1-9][0-9]*)\z/';
        if (preg_match($pattern, $minInclusive) !== 1 || preg_match($pattern, $maxExclusive) !== 1) {
            return false;
        }
        return version_compare($minInclusive, $maxExclusive, '<')
            && version_compare(self::API_VERSION, $minInclusive, '>=')
            && version_compare(self::API_VERSION, $maxExclusive, '<');
    }

    public function registerModule(string $id, PageDefinition ...$pages): void
    {
        try {
            $this->registry->register($id, ...$pages);
        } catch (RegistrationException $exception) {
            // Diagnostics are request-local, bounded and never contain consumer data.
            if (count($this->diagnostics) < 100) {
                $this->diagnostics[] = 'registration_rejected';
            }
            throw $exception;
        }
    }

    public function hasModule(string $id): bool
    {
        return $this->registry->hasModule($id);
    }

    /** @return list<string> */
    public function diagnostics(): array
    {
        return $this->diagnostics;
    }
}
