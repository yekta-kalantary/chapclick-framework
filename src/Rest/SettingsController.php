<?php

declare(strict_types=1);

namespace Chapclick\Rest;

use Chapclick\Core\ModuleRegistry;
use Chapclick\Core\RegisteredPage;
use Chapclick\Settings\SettingsException;
use Chapclick\Settings\SettingsService;
use JsonException;
use stdClass;
use WP_Error;
use WP_REST_Request;
use WP_REST_Response;
use WP_REST_Server;

/** @internal REST transport. The WordPress authentication layer runs before permissions. */
final readonly class SettingsController
{
    private const NAMESPACE = 'chapclick/v1';

    public function __construct(private ModuleRegistry $registry, private SettingsService $settings)
    {
    }

    public static function url(RegisteredPage $page): string
    {
        return rest_url(self::NAMESPACE . '/modules/' . $page->module . '/pages/' . $page->id . '/settings');
    }

    public function register(): void
    {
        register_rest_route(self::NAMESPACE, '/modules/(?P<module>[a-z][a-z0-9-]{0,47})/pages/(?P<page>[a-z][a-z0-9-]{0,47})/settings', [
            [
                'methods' => 'GET',
                'callback' => [$this, 'get'],
                'permission_callback' => [$this, 'permission'],
            ],
            [
                'methods' => 'PUT',
                'callback' => [$this, 'put'],
                'permission_callback' => [$this, 'permission'],
            ],
        ]);
    }

    public function permission(WP_REST_Request $request): true|WP_Error
    {
        $page = $this->page($request);
        if ($page === null) {
            return $this->error('not_found');
        }
        if (! $this->settings->canAccess($page)) {
            return new WP_Error(
                'rest_forbidden',
                __('You are not allowed to access this page.', 'chapclick-framework'),
                ['status' => rest_authorization_required_code()]
            );
        }
        return true;
    }

    public function get(WP_REST_Request $request): WP_REST_Response|WP_Error
    {
        $page = $this->page($request);
        if ($page === null) {
            return $this->error('not_found');
        }
        $permission = $this->permission($request);
        if ($permission !== true) {
            return $permission;
        }
        try {
            return $this->response($page, $this->settings->read($page), true);
        } catch (SettingsException $exception) {
            return $this->error($exception->reason, $exception->fields);
        }
    }

    public function put(WP_REST_Request $request): WP_REST_Response|WP_Error
    {
        $page = $this->page($request);
        if ($page === null) {
            return $this->error('not_found');
        }
        $permission = $this->permission($request);
        if ($permission !== true) {
            return $permission;
        }
        if (strlen($request->get_body()) > 262144) {
            return $this->error('payload_too_large');
        }
        $contentType = $request->get_content_type();
        if (($contentType['value'] ?? null) !== 'application/json') {
            return $this->error('invalid_request');
        }
        try {
            $body = json_decode($request->get_body(), false, 32, JSON_THROW_ON_ERROR);
        } catch (JsonException) {
            return $this->error('invalid_request');
        }
        if (
            ! $body instanceof stdClass
            || count(get_object_vars($body)) !== 3
            || ! is_int($body->schemaVersion ?? null)
            || ! is_int($body->settingsVersion ?? null)
            || ! ($body->values ?? null) instanceof stdClass
        ) {
            return $this->error('invalid_request');
        }
        if ($body->schemaVersion !== 1 || $body->settingsVersion !== $page->settingsVersion) {
            return $this->error('schema_mismatch');
        }
        try {
            // URL params own identity; JSON/query parameters cannot override them.
            return $this->response($page, $this->settings->save($page, get_object_vars($body->values)), false);
        } catch (SettingsException $exception) {
            return $this->error($exception->reason, $exception->fields);
        }
    }

    /** @internal Also applies to core-generated authentication/validation errors. */
    public function noStore(WP_REST_Response $response, WP_REST_Server $server, WP_REST_Request $request): WP_REST_Response
    {
        if (str_starts_with(strtolower($request->get_route()), '/' . self::NAMESPACE . '/')) {
            $response->header('Cache-Control', 'no-store');
        }
        return $response;
    }

    private function page(WP_REST_Request $request): ?RegisteredPage
    {
        $url = $request->get_url_params();
        return $this->registry->findPage((string) ($url['module'] ?? ''), (string) ($url['page'] ?? ''));
    }

    /** @param array<string, string|bool|int|float|list<string>|list<int>|null> $values */
    private function response(RegisteredPage $page, array $values, bool $includeSchema): WP_REST_Response
    {
        $data = ['schemaVersion' => 1, 'settingsVersion' => $page->settingsVersion, 'values' => (object) $values];
        if ($includeSchema) {
            $data['schema'] = $page->schema();
        }
        $response = new WP_REST_Response($data, 200);
        $response->header('Cache-Control', 'no-store');
        return $response;
    }

    /** @param array<string, list<string>> $fields */
    private function error(string $reason, array $fields = []): WP_Error
    {
        if ($reason === 'forbidden') {
            return new WP_Error(
                'rest_forbidden',
                __('You are not allowed to access this page.', 'chapclick-framework'),
                ['status' => rest_authorization_required_code()]
            );
        }
        [$status, $message] = match ($reason) {
            'invalid_request' => [400, __('Invalid settings request.', 'chapclick-framework')],
            'not_found' => [404, __('Settings page not found.', 'chapclick-framework')],
            'schema_mismatch' => [409, __('Settings schema changed. Reload this page.', 'chapclick-framework')],
            'migration_required' => [409, __('Settings require a migration. Contact the plugin maintainer.', 'chapclick-framework')],
            'payload_too_large' => [413, __('Settings payload is too large.', 'chapclick-framework')],
            'validation_failed' => [422, __('Review the fields.', 'chapclick-framework')],
            default => [500, __('Settings could not be stored or read.', 'chapclick-framework')],
        };
        $data = ['status' => $status];
        if ($reason === 'validation_failed') {
            $mapped = [];
            foreach ($fields as $name => $codes) {
                foreach ($codes as $code) {
                    $mapped[$name][] = ['code' => $code, 'message' => match ($code) {
                        'required' => __('This field is required.', 'chapclick-framework'),
                        'missing' => __('This field is missing.', 'chapclick-framework'),
                        'length' => __('The value is too long.', 'chapclick-framework'),
                        'option' => __('Choose a valid option.', 'chapclick-framework'),
                        'format' => __('Enter a valid address.', 'chapclick-framework'),
                        'range' => __('The number is outside the allowed range.', 'chapclick-framework'),
                        'step' => __('The number does not match the allowed increment.', 'chapclick-framework'),
                        'selection' => __('Choose valid options within the allowed selection count.', 'chapclick-framework'),
                        'selection_count' => __('Choose the required number of options.', 'chapclick-framework'),
                        'field_format' => __('Enter a valid value within the allowed range.', 'chapclick-framework'),
                        'attachment' => __('The media selection is unavailable or not permitted.', 'chapclick-framework'),
                        default => __('Invalid field value.', 'chapclick-framework'),
                    }];
                }
            }
            $data['fields'] = (object) $mapped;
        }
        return new WP_Error('chapclick_' . $reason, $message, $data);
    }
}
