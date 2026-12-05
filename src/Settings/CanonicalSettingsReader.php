<?php

declare(strict_types=1);

namespace Chapclick\Settings;

use Chapclick\Contracts\SettingsIdentity;
use Chapclick\Contracts\SettingsStore;
use Chapclick\Core\RegisteredPage;
use Closure;

/** @internal Shared canonical read path; callers supply their own access policy. */
final readonly class CanonicalSettingsReader
{
    public function __construct(private SettingsStore $store, private ValueValidator $validator)
    {
    }

    /**
     * @param list<array<string, mixed>> $nodes
     * @return array<string, array<string, mixed>>
     */
    public static function fields(array $nodes): array
    {
        $fields = [];
        foreach ($nodes as $node) {
            if ($node['type'] === 'section' || $node['type'] === 'grid') {
                $fields += self::fields($node['children']);
            } else {
                $fields[$node['name']] = $node;
            }
        }
        return $fields;
    }

    /**
     * @param Closure(): void $guard
     * @return array<string, string|bool|int|float|list<string>|list<int>|null>
     */
    public function read(RegisteredPage $page, Closure $guard): array
    {
        $guard();
        $fields = self::fields($page->nodes);
        $document = $this->store->read(new SettingsIdentity($page->module, $page->id));
        $guard();
        if ($document !== null && $document->settingsVersion !== $page->settingsVersion) {
            throw new SettingsException('migration_required');
        }
        $stored = $document === null ? [] : $document->values;
        if (array_diff_key($stored, $fields) !== []) {
            throw new SettingsException('migration_required');
        }
        $values = [];
        foreach ($fields as $name => $field) {
            // Missing fields get defaults in memory only. Required is enforced on visible writes.
            $value = array_key_exists($name, $stored) ? $stored[$name] : $field['default'];
            try {
                $values[$name] = $this->validator->normalize($field, $value, false);
            } catch (SettingsException) {
                throw new SettingsException('storage_failed');
            }
            // Never silently repair a noncanonical stored value during an unrelated save.
            if (array_key_exists($name, $stored) && $values[$name] !== $value) {
                throw new SettingsException('storage_failed');
            }
        }
        $guard();
        return $values;
    }
}
