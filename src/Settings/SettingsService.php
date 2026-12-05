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
        private CanonicalSettingsReader $reader,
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

    /** @return array<string, string|bool|int|float|list<string>|list<int>|null> */
    public function read(RegisteredPage $page): array
    {
        $this->requireAccess($page);
        return $this->reader->read($page, function () use ($page): void {
            $this->requireAccess($page);
        });
    }

    /**
     * @param array<string, mixed> $submitted
     * @return array<string, string|bool|int|float|list<string>|list<int>|null>
     */
    public function save(RegisteredPage $page, array $submitted): array
    {
        $this->requireAccess($page);
        $fields = CanonicalSettingsReader::fields($page->nodes);
        if (array_diff_key($submitted, $fields) !== []) {
            throw new SettingsException('invalid_request');
        }
        $baseline = $this->read($page);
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
     * @param array<string, array<string, mixed>> $fields
     * @param array<string, mixed> $submitted
     * @param array<string, string|bool|int|float|list<string>|list<int>|null> $values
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
            $normalized = $this->validator->normalize($field, $submitted[$name], $field['required'] ?? false);
            if ($normalized !== $values[$name]) {
                $this->validator->authorizeMediaChange($field, $normalized);
            }
            $values[$name] = $normalized;
        } catch (SettingsException $exception) {
            $errors[$name] = [$exception->reason];
        }
    }

    private function identity(RegisteredPage $page): SettingsIdentity
    {
        return new SettingsIdentity($page->module, $page->id);
    }
}
