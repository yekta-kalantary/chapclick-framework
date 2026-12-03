<?php

declare(strict_types=1);

namespace Chapclick\Storage;

use Chapclick\Contracts\MigrationException;
use Chapclick\Contracts\MigrationStore;
use Chapclick\Contracts\SettingsDocument;
use Chapclick\Contracts\SettingsIdentity;
use Chapclick\Settings\SettingsException;
use Closure;
use stdClass;
use Throwable;

/** @internal WordPress site-local option adapter. */
final class OptionStore implements MigrationStore
{
    private bool $writing = false;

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
                || (! is_string($value) && ! is_bool($value) && $value !== null && \Chapclick\Schema\ScalarRules::scaled($value) === null)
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
        try {
            $this->locked($id, function (Closure $guard) use ($id, $document): void {
                $before = $this->fresh($id);
                $desired = $document->toArray();
                if ($before !== null && $before->settingsVersion !== $document->settingsVersion) {
                    throw new SettingsException('migration_required');
                }
                if ($before?->toArray() === $desired) {
                    return;
                }
                $guard();
                update_option($id->optionKey(), $desired, false);
                $guard();
                if ($this->fresh($id)?->toArray() !== $desired) {
                    throw new SettingsException('storage_failed');
                }
            });
        } catch (MigrationException) {
            throw new SettingsException('storage_failed');
        }
    }

    public function replaceVersion(
        SettingsIdentity $id,
        SettingsDocument $expected,
        SettingsDocument $desired,
        Closure $guard
    ): void {
        if ($desired->settingsVersion <= $expected->settingsVersion) {
            throw new MigrationException('downgrade_forbidden');
        }
        $this->locked($id, function (Closure $lockGuard) use ($id, $expected, $desired, $guard): void {
            $guard();
            try {
                $before = $this->fresh($id);
            } catch (SettingsException) {
                throw new MigrationException('storage_failed');
            }
            $guard();
            if ($before?->toArray() !== $expected->toArray()) {
                throw new MigrationException('conflict');
            }
            $lockGuard();
            $guard();
            try {
                update_option($id->optionKey(), $desired->toArray(), false);
                $lockGuard();
                $guard();
                if ($this->fresh($id)?->toArray() !== $desired->toArray()) {
                    throw new MigrationException('commit_uncertain');
                }
            } catch (Throwable) {
                // A hook may have failed after the database write. Never blindly restore/retry.
                throw new MigrationException('commit_uncertain');
            }
        });
    }

    private function fresh(SettingsIdentity $id): ?SettingsDocument
    {
        // Invalidate local and persistent option caches before checking the guarded document.
        wp_cache_delete($id->optionKey(), 'options');
        wp_cache_delete('alloptions', 'options');
        wp_cache_delete('notoptions', 'options');
        return $this->read($id);
    }

    /** @param Closure(Closure(): void): void $operation */
    private function locked(SettingsIdentity $id, Closure $operation): void
    {
        global $wpdb;
        if ($this->writing) {
            throw new MigrationException('lock_busy');
        }
        $site = get_current_blog_id();
        // MySQL lock names are at most 64 characters, scoped to server/database/table/page.
        if (! defined('DB_NAME')) {
            throw new MigrationException('lock_busy');
        }
        $name = 'cc:' . substr(hash('sha256', (string) constant('DB_NAME') . ':' . $wpdb->options . ':' . $id->optionKey()), 0, 61);
        $acquired = $wpdb->get_var($wpdb->prepare('SELECT GET_LOCK(%s, 0)', $name));
        if ((string) $acquired !== '1') {
            throw new MigrationException('lock_busy');
        }
        $this->writing = true;
        try {
            $guard = static function () use ($wpdb, $name, $site): void {
                if (get_current_blog_id() !== $site) {
                    throw new MigrationException('site_mismatch');
                }
                $owned = $wpdb->get_var($wpdb->prepare('SELECT IS_USED_LOCK(%s) = CONNECTION_ID()', $name));
                if ((string) $owned !== '1') {
                    throw new MigrationException('lock_lost');
                }
            };
            $guard();
            $operation($guard);
        } finally {
            $wpdb->get_var($wpdb->prepare('SELECT RELEASE_LOCK(%s)', $name));
            $this->writing = false;
        }
    }
}
