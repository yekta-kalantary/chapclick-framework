<?php

declare(strict_types=1);

namespace Chapclick\Settings;

use Chapclick\Contracts\SettingsReadException;
use Chapclick\Contracts\SettingsSnapshot;
use Chapclick\Core\ModuleRegistry;

/** @internal Read-only entry for trusted PHP; never use as a REST authorization shortcut. */
final readonly class RegistrySettingsReader
{
    public function __construct(private ModuleRegistry $registry, private CanonicalSettingsReader $reader)
    {
    }

    public function read(string $module, string $page): SettingsSnapshot
    {
        $this->requireReadySite();
        $definition = $this->registry->findPage($module, $page);
        if ($definition === null) {
            throw new SettingsReadException('not_found');
        }
        try {
            $values = $this->reader->read($definition, function (): void {
                $this->requireReadySite();
            });
        } catch (SettingsException $exception) {
            if ($exception->reason === 'migration_required') {
                throw new SettingsReadException('migration_required');
            }
            throw new SettingsReadException('storage_failed');
        }
        return new SettingsSnapshot($definition->module, $definition->id, $definition->settingsVersion, $values);
    }

    private function requireReadySite(): void
    {
        if (! $this->registry->isCurrentSite()) {
            throw new SettingsReadException('site_mismatch');
        }
        if (! $this->registry->isFrozen()) {
            throw new SettingsReadException('not_ready');
        }
    }
}
