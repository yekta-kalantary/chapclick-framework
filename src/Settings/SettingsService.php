<?php

declare(strict_types=1);

namespace Chapclick\Settings;

use Chapclick\Contracts\SettingsDocument;
use Chapclick\Contracts\SettingsIdentity;
use Chapclick\Contracts\SettingsStore;
use Chapclick\Core\RegisteredPage;
use Closure;

/** @internal Applies trusted schema rules before touching persistence. */
final readonly class SettingsService
{
    /** @param Closure(RegisteredPage): bool $authorize */
    public function __construct(
        private SettingsStore $store,
        private ValueValidator $validator,
        private Closure $authorize,
    ) {
    }

    public function canAccess(RegisteredPage $page): bool
    {
        return ($this->authorize)($page);
    }

    private function requireAccess(RegisteredPage $page): void
    {
        if (! $this->canAccess($page)) {
            throw new SettingsException('forbidden');
        }
    }

    /** @return array<string, string|bool|null> */
    public function read(RegisteredPage $page): array
    {
        $this->requireAccess($page);
        return $this->baseline($page, $this->fields($page->nodes));
    }

    /**
     * @param array<string, mixed> $submitted
     * @return array<string, string|bool|null>
     */
    public function save(RegisteredPage $page, array $submitted): array
    {
        $this->requireAccess($page);
        $fields = $this->fields($page->nodes);
        if (array_diff_key($submitted, $fields) !== []) {
            throw new SettingsException('invalid_request');
        }
        $baseline = $this->baseline($page, $fields);
        $values = $baseline;
        $errors = [];
        $visited = [];
        foreach (array_keys($fields) as $name) {
            $this->resolve($name, $fields, $submitted, $values, $errors, $visited);
        }
        if ($errors !== []) {
            $exception = SettingsException::validation($errors);
            throw $exception;
        }
        $document = new SettingsDocument($page->settingsVersion, $values);
        // Keep canonical JSON small enough to be read and edited again.
        $encoded = json_encode($values, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        if ($encoded === false || strlen($encoded) > 250000) {
            throw new SettingsException('payload_too_large');
        }
        // Normalizers and hooks are trusted PHP, but must not move this write to another site.
        $this->requireAccess($page);
        $this->store->write($this->identity($page), $document);
        return $values;
    }

    /**
     * @param list<array<string, mixed>> $nodes
     * @return array<string, array<string, mixed>>
     */
    private function fields(array $nodes): array
    {
        $fields = [];
        foreach ($nodes as $node) {
            if ($node['type'] === 'section' || $node['type'] === 'grid') {
                $fields += $this->fields($node['children']);
            } else {
                $fields[$node['name']] = $node;
            }
        }
        return $fields;
    }

    /**
     * @param array<string, array<string, mixed>> $fields
     * @return array<string, string|bool|null>
     */
    private function baseline(RegisteredPage $page, array $fields): array
    {
        $document = $this->store->read($this->identity($page));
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
        $this->requireAccess($page);
        return $values;
    }

    /**
     * @param array<string, array<string, mixed>> $fields
     * @param array<string, mixed> $submitted
     * @param array<string, string|bool|null> $values
     * @param array<string, list<string>> $errors
     * @param array<string, bool> $visited
     */
    private function resolve(
        string $name,
        array $fields,
        array $submitted,
        array &$values,
        array &$errors,
        array &$visited
    ): void {
        if (isset($visited[$name])) {
            return;
        }
        $field = $fields[$name];
        if (isset($field['visibleWhen'])) {
            $condition = $field['visibleWhen'];
            $controller = $condition['field'];
            $this->resolve($controller, $fields, $submitted, $values, $errors, $visited);
            if (isset($errors[$controller]) || $values[$controller] !== $condition['equals']) {
                // A hidden field retains its baseline, irrespective of submitted content.
                $visited[$name] = true;
                return;
            }
        }
        $visited[$name] = true;
        if (! array_key_exists($name, $submitted)) {
            $errors[$name] = ['missing'];
            return;
        }
        try {
            $values[$name] = $this->validator->normalize($field, $submitted[$name], $field['required'] ?? false);
        } catch (SettingsException $exception) {
            $errors[$name] = [$exception->reason];
        }
    }

    private function identity(RegisteredPage $page): SettingsIdentity
    {
        return new SettingsIdentity($page->module, $page->id);
    }
}
