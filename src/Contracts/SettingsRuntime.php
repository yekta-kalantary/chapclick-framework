<?php

declare(strict_types=1);

namespace Chapclick\Contracts;

/** Public, additive API 1.2.0 for trusted installed PHP. */
interface SettingsRuntime extends Runtime
{
    /** @throws SettingsReadException */
    public function settings(string $module, string $page): SettingsSnapshot;
}
