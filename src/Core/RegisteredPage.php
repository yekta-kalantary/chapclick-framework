<?php

declare(strict_types=1);

namespace Chapclick\Core;

/** @internal */
final readonly class RegisteredPage
{
    public function __construct(
        public string $module,
        public string $id,
        public string $title,
        public string $capability,
        public int $settingsVersion,
    ) {
    }

    public function slug(): string
    {
        return 'chapclick-' . hash('sha256', $this->module . ':' . $this->id);
    }
}
