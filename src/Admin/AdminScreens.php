<?php

declare(strict_types=1);

namespace Chapclick\Admin;

use Chapclick\Core\RegisteredPage;

/** @internal Tracks actual WordPress hook suffixes, not query-string guesses. */
final class AdminScreens
{
    /** @var array<string, RegisteredPage> */
    private array $screens = [];

    public function remember(string $hookSuffix, RegisteredPage $page): void
    {
        if ($hookSuffix !== '' && ! isset($this->screens[$hookSuffix])) {
            $this->screens[$hookSuffix] = $page;
        }
    }

    public function owns(string $hookSuffix): bool
    {
        return isset($this->screens[$hookSuffix]);
    }

    public function page(string $hookSuffix): ?RegisteredPage
    {
        return $this->screens[$hookSuffix] ?? null;
    }
}
