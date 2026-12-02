<?php

declare(strict_types=1);

namespace Chapclick\Storage;

use Chapclick\Contracts\SettingsDocument;
use Chapclick\Contracts\SettingsIdentity;
use Chapclick\Contracts\SettingsStore;
use Chapclick\Settings\SettingsException;
use stdClass;

/** @internal WordPress site-local option adapter. */
final class OptionStore implements SettingsStore
{
    public function read(SettingsIdentity $id): ?SettingsDocument
    {
        // A distinct sentinel detects absence without treating false/null as missing.
        $missing = new stdClass();
        $raw = get_option($id->optionKey(), $missing);
        if ($raw === $missing) {
            return null;
        }
        if (
            ! is_array($raw)
            || count($raw) !== 2
            || ! is_int($raw['settingsVersion'] ?? null)
            || $raw['settingsVersion'] < 1
            || ! is_array($raw['values'] ?? null)
            || count($raw['values']) > 200
        ) {
            throw new SettingsException('storage_failed');
        }
        foreach ($raw['values'] as $name => $value) {
            if (
                ! is_string($name)
                || preg_match('/\A[a-z][a-z0-9_]{0,63}\z/', $name) !== 1
                || (! is_string($value) && ! is_bool($value) && $value !== null)
                || (is_string($value) && preg_match('//u', $value) !== 1)
            ) {
                throw new SettingsException('storage_failed');
            }
        }
        $encoded = json_encode($raw['values'], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        if ($encoded === false || strlen($encoded) > 250000) {
            throw new SettingsException('storage_failed');
        }
        return new SettingsDocument($raw['settingsVersion'], $raw['values']);
    }

    public function write(SettingsIdentity $id, SettingsDocument $document): void
    {
        $before = $this->read($id);
        $desired = $document->toArray();
        if ($before !== null && $before->settingsVersion !== $document->settingsVersion) {
            throw new SettingsException('migration_required');
        }
        if ($before?->toArray() === $desired) {
            return;
        }
        // update_option creates a missing option and accepts an explicit autoload=false.
        update_option($id->optionKey(), $desired, false);
        if ($this->read($id)?->toArray() !== $desired) {
            throw new SettingsException('storage_failed');
        }
    }
}
