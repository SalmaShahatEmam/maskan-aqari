<?php

namespace App\Support\Postman;

use Illuminate\Support\Arr;
use Illuminate\Support\Str;

/**
 * Converts a Scramble OpenAPI 3.x document into a Postman Collection v2.1.0
 * and Environment JSON while preserving existing manual scripts and examples on sync.
 */
class OpenApiToPostmanConverter
{
    /** @var array<string, mixed> */
    private array $schemas = [];

    /**
     * Build/merge a Postman Collection v2.1.0 payload from an OpenAPI array.
     *
     * @param  array<string, mixed>  $openApi
     * @param  array<string, mixed>|null  $existingCollection
     * @return array<string, mixed>
     */
    public function convert(array $openApi, ?array $existingCollection = null): array
    {
        $this->schemas = $openApi['components']['schemas'] ?? [];

        $existingRequests = $existingCollection
            ? $this->indexExistingRequests($existingCollection['item'] ?? [])
            : [];

        $folders = [];

        foreach ($openApi['paths'] ?? [] as $rawPath => $pathItem) {
            if (! is_array($pathItem)) {
                continue;
            }

            foreach ($pathItem as $httpMethod => $operation) {
                $method = strtoupper((string) $httpMethod);
                if (! in_array($method, ['GET', 'POST', 'PUT', 'PATCH', 'DELETE', 'OPTIONS', 'HEAD'], true)) {
                    continue;
                }
                if (! is_array($operation)) {
                    continue;
                }

                $tag = (string) ($operation['tags'][0] ?? 'General');
                $requestKey = $this->buildRequestMatchKey($method, (string) $rawPath);
                $existingItem = $existingRequests[$requestKey] ?? null;

                $item = $this->buildRequestItem($method, (string) $rawPath, $operation, $existingItem);
                $this->insertIntoTagFolder($folders, $tag, $item);
            }
        }

        $collectionName = (string) ($openApi['info']['title'] ?? config('app.name', 'Laravel API')).' - API Collection';

        $collection = [
            'info' => [
                '_postman_id' => $existingCollection['info']['_postman_id'] ?? (string) Str::uuid(),
                'name' => $existingCollection['info']['name'] ?? $collectionName,
                'description' => (string) ($openApi['info']['description'] ?? ''),
                'schema' => 'https://schema.getpostman.com/json/collection/v2.1.0/collection.json',
            ],
            'auth' => $existingCollection['auth'] ?? [
                'type' => 'bearer',
                'bearer' => [
                    [
                        'key' => 'token',
                        'value' => '{{token}}',
                        'type' => 'string',
                    ],
                ],
            ],
            'item' => $this->finalizeFolderTree($folders),
        ];

        if (! empty($existingCollection['event'])) {
            $collection['event'] = $existingCollection['event'];
        }

        if (! empty($existingCollection['variable'])) {
            $collection['variable'] = $existingCollection['variable'];
        }

        return $collection;
    }

    /**
     * Build/merge a Postman Environment JSON containing shared project variables.
     *
     * @param  array<string, mixed>|null  $existingEnvironment
     * @return array<string, mixed>
     */
    public function buildEnvironment(?array $existingEnvironment = null): array
    {
        $defaults = [
            'base_url' => [
                'value' => rtrim((string) config('app.url', 'http://localhost'), '/'),
                'type' => 'default',
            ],
            'token' => [
                'value' => '',
                'type' => 'secret',
            ],
            'api_key' => [
                'value' => '',
                'type' => 'secret',
            ],
            'locale' => [
                'value' => (string) config('app.locale', 'en'),
                'type' => 'default',
            ],
        ];

        $existingValues = [];
        foreach ($existingEnvironment['values'] ?? [] as $entry) {
            if (is_array($entry) && isset($entry['key'])) {
                $existingValues[(string) $entry['key']] = $entry;
            }
        }

        $values = [];
        foreach ($defaults as $key => $meta) {
            $existing = $existingValues[$key] ?? null;
            $values[] = [
                'key' => $key,
                'value' => $existing['value'] ?? $meta['value'],
                'type' => $existing['type'] ?? $meta['type'],
                'enabled' => $existing['enabled'] ?? true,
            ];
            unset($existingValues[$key]);
        }

        foreach ($existingValues as $customEntry) {
            $values[] = $customEntry;
        }

        return [
            'id' => $existingEnvironment['id'] ?? (string) Str::uuid(),
            'name' => $existingEnvironment['name'] ?? config('app.name', 'Laravel API').' - Local Environment',
            'values' => $values,
            '_postman_variable_scope' => 'environment',
        ];
    }

    /**
     * @param  array<string, mixed>  $operation
     * @param  array<string, mixed>|null  $existingItem
     * @return array<string, mixed>
     */
    private function buildRequestItem(string $method, string $rawPath, array $operation, ?array $existingItem): array
    {
        $parameters = $operation['parameters'] ?? [];
        $pathParams = array_values(array_filter($parameters, fn ($p) => ($p['in'] ?? '') === 'path'));
        $queryParams = array_values(array_filter($parameters, fn ($p) => ($p['in'] ?? '') === 'query'));
        $headerParams = array_values(array_filter($parameters, fn ($p) => ($p['in'] ?? '') === 'header'));

        $postmanPath = $this->convertPathToPostman($rawPath);
        $pathSegments = array_values(array_filter(explode('/', ltrim($postmanPath, '/')), fn ($s) => $s !== ''));

        $url = [
            'raw' => '{{base_url}}'.$postmanPath,
            'host' => ['{{base_url}}'],
            'path' => $pathSegments,
        ];

        if (! empty($pathParams)) {
            $url['variable'] = array_map(function (array $param): array {
                $schema = $this->resolveSchema($param['schema'] ?? ['type' => 'string']);

                return [
                    'key' => (string) $param['name'],
                    'value' => (string) ($param['example'] ?? $this->exampleForScalar($schema, (string) $param['name'])),
                    'description' => (string) ($param['description'] ?? ''),
                ];
            }, $pathParams);
        }

        if (! empty($queryParams)) {
            $url['query'] = array_map(function (array $param): array {
                $name = (string) $param['name'];
                $required = (bool) ($param['required'] ?? false);
                $schema = $this->resolveSchema($param['schema'] ?? ['type' => 'string']);
                $hasDefault = array_key_exists('default', $schema) || array_key_exists('example', $param);
                $value = $param['example'] ?? $schema['default'] ?? $this->exampleForScalar($schema, $name);

                $isEnabled = $required || in_array($name, ['page', 'limit'], true);

                return [
                    'key' => $name,
                    'value' => is_bool($value) ? ($value ? 'true' : 'false') : (string) ($hasDefault || $required ? $value : $value),
                    'description' => (string) ($param['description'] ?? ''),
                    'disabled' => ! $isEnabled,
                ];
            }, $queryParams);
        }

        [$body, $bodyContentType] = $this->buildRequestBody($operation['requestBody'] ?? null);

        $headers = $this->buildHeaders($headerParams, $bodyContentType);

        $request = [
            'method' => $method,
            'header' => $headers,
            'url' => $url,
            'description' => (string) ($operation['description'] ?? ''),
        ];

        if (isset($operation['security']) && $operation['security'] === []) {
            $request['auth'] = ['type' => 'noauth'];
        }

        if ($body !== null) {
            $request['body'] = $body;
        }

        $item = [
            'name' => $this->resolveOperationName($method, $rawPath, $operation),
            'request' => $request,
            'response' => $this->mergeResponseExamples($operation, $request, $existingItem),
        ];

        if (! empty($existingItem['event'])) {
            $item['event'] = $existingItem['event'];
        }

        return $item;
    }

    /**
     * @param  array<int, array<string, mixed>>  $headerParams
     * @return array<int, array<string, mixed>>
     */
    private function buildHeaders(array $headerParams, ?string $bodyContentType): array
    {
        $headers = [];
        $seen = [];

        if ($bodyContentType === 'application/json') {
            $headers[] = [
                'key' => 'Content-Type',
                'value' => 'application/json',
                'type' => 'text',
            ];
            $seen['content-type'] = true;
        }

        foreach ($headerParams as $param) {
            $name = (string) $param['name'];
            $lower = strtolower($name);
            if (isset($seen[$lower])) {
                continue;
            }
            $seen[$lower] = true;

            $value = match ($lower) {
                'accept' => 'application/json',
                'accept-language' => '{{locale}}',
                'api-key' => '{{api_key}}',
                default => (string) ($param['example'] ?? $param['schema']['default'] ?? ''),
            };

            $headers[] = [
                'key' => $name,
                'value' => $value,
                'type' => 'text',
                'description' => (string) ($param['description'] ?? ''),
            ];
        }

        if (! isset($seen['accept'])) {
            array_unshift($headers, [
                'key' => 'Accept',
                'value' => 'application/json',
                'type' => 'text',
            ]);
        }

        return $headers;
    }

    /**
     * @param  array<string, mixed>|null  $requestBody
     * @return array{0: array<string, mixed>|null, 1: string|null}
     */
    private function buildRequestBody(?array $requestBody): array
    {
        if (! $requestBody || empty($requestBody['content']) || ! is_array($requestBody['content'])) {
            return [null, null];
        }

        $content = $requestBody['content'];
        $mediaType = isset($content['multipart/form-data'])
            ? 'multipart/form-data'
            : (string) array_key_first($content);

        $schema = $this->resolveSchema($content[$mediaType]['schema'] ?? []);

        if ($mediaType === 'multipart/form-data') {
            return [
                [
                    'mode' => 'formdata',
                    'formdata' => $this->buildFormDataFields($schema),
                ],
                $mediaType,
            ];
        }

        $example = $this->generateExampleFromSchema($schema);

        return [
            [
                'mode' => 'raw',
                'raw' => json_encode($example, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) ?: '{}',
                'options' => [
                    'raw' => [
                        'language' => 'json',
                    ],
                ],
            ],
            $mediaType,
        ];
    }

    /**
     * @param  array<string, mixed>  $schema
     * @return array<int, array<string, mixed>>
     */
    private function buildFormDataFields(array $schema, string $prefix = ''): array
    {
        $schema = $this->resolveSchema($schema);
        $fields = [];

        foreach ($schema['properties'] ?? [] as $propName => $propSchema) {
            $propSchema = $this->resolveSchema($propSchema);
            $fieldKey = $prefix === '' ? (string) $propName : "{$prefix}[{$propName}]";
            $type = $this->primarySchemaType($propSchema);

            if ($type === 'object' && ! empty($propSchema['properties'])) {
                $fields = array_merge($fields, $this->buildFormDataFields($propSchema, $fieldKey));
                continue;
            }

            if ($type === 'array') {
                $itemSchema = $this->resolveSchema($propSchema['items'] ?? ['type' => 'string']);
                if ($this->primarySchemaType($itemSchema) === 'object' && ! empty($itemSchema['properties'])) {
                    $fields = array_merge($fields, $this->buildFormDataFields($itemSchema, "{$fieldKey}[0]"));
                } elseif (($itemSchema['format'] ?? '') === 'binary') {
                    $fields[] = [
                        'key' => "{$fieldKey}[]",
                        'type' => 'file',
                        'src' => [],
                        'description' => (string) ($propSchema['description'] ?? ''),
                    ];
                } else {
                    $fields[] = [
                        'key' => "{$fieldKey}[0]",
                        'value' => (string) $this->exampleForScalar($itemSchema, (string) $propName),
                        'type' => 'text',
                        'description' => (string) ($propSchema['description'] ?? ''),
                    ];
                }
                continue;
            }

            if (($propSchema['format'] ?? '') === 'binary') {
                $fields[] = [
                    'key' => $fieldKey,
                    'type' => 'file',
                    'src' => [],
                    'description' => (string) ($propSchema['description'] ?? ''),
                ];
                continue;
            }

            $value = $this->generateExampleFromSchema($propSchema, (string) $propName);
            $fields[] = [
                'key' => $fieldKey,
                'value' => is_bool($value) ? ($value ? '1' : '0') : (is_scalar($value) ? (string) $value : ''),
                'type' => 'text',
                'description' => (string) ($propSchema['description'] ?? ''),
            ];
        }

        return $fields;
    }

    /**
     * @param  array<string, mixed>  $operation
     * @param  array<string, mixed>  $request
     * @param  array<string, mixed>|null  $existingItem
     * @return array<int, array<string, mixed>>
     */
    private function mergeResponseExamples(array $operation, array $request, ?array $existingItem): array
    {
        $existingResponses = $existingItem['response'] ?? [];
        $manualResponses = array_values(array_filter(
            is_array($existingResponses) ? $existingResponses : [],
            fn ($resp) => is_array($resp) && ($resp['name'] ?? '') !== 'Auto-Generated 200 Example',
        ));

        $successResponse = $operation['responses']['200'] ?? $operation['responses']['201'] ?? null;
        if (! is_array($successResponse)) {
            return $manualResponses;
        }

        $jsonSchema = $successResponse['content']['application/json']['schema'] ?? null;
        if (! is_array($jsonSchema)) {
            return $manualResponses;
        }

        $exampleBody = $this->generateExampleFromSchema($this->resolveSchema($jsonSchema));

        $autoExample = [
            'name' => 'Auto-Generated 200 Example',
            'originalRequest' => $request,
            'status' => 'OK',
            'code' => isset($operation['responses']['201']) ? 201 : 200,
            '_postman_previewlanguage' => 'json',
            'header' => [
                [
                    'key' => 'Content-Type',
                    'value' => 'application/json',
                ],
            ],
            'body' => json_encode($exampleBody, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) ?: '{}',
        ];

        return [...$manualResponses, $autoExample];
    }

    /**
     * @param  array<string, mixed>  $schema
     * @param  array<string, bool>  $visitedRefs
     */
    private function generateExampleFromSchema(array $schema, string $fieldName = '', array $visitedRefs = []): mixed
    {
        if (isset($schema['$ref']) && is_string($schema['$ref'])) {
            $refName = Str::afterLast($schema['$ref'], '/');
            if (isset($visitedRefs[$refName])) {
                return new \stdClass();
            }
            $visitedRefs[$refName] = true;
            $schema = $this->resolveSchema($schema);
        }

        if (isset($schema['allOf']) && is_array($schema['allOf'])) {
            $merged = [];
            foreach ($schema['allOf'] as $subSchema) {
                $val = $this->generateExampleFromSchema($this->resolveSchema($subSchema), $fieldName, $visitedRefs);
                if (is_array($val)) {
                    $merged = array_merge($merged, $val);
                }
            }

            return $merged;
        }

        if (isset($schema['anyOf']) && is_array($schema['anyOf'])) {
            foreach ($schema['anyOf'] as $option) {
                $resolvedOption = $this->resolveSchema($option);
                if ($this->primarySchemaType($resolvedOption) !== 'null') {
                    return $this->generateExampleFromSchema($resolvedOption, $fieldName, $visitedRefs);
                }
            }
        }

        if (array_key_exists('const', $schema)) {
            return $schema['const'];
        }
        if (array_key_exists('example', $schema)) {
            return $schema['example'];
        }
        if (! empty($schema['examples']) && is_array($schema['examples'])) {
            return Arr::first($schema['examples']);
        }
        if (array_key_exists('default', $schema)) {
            return $schema['default'];
        }
        if (! empty($schema['enum']) && is_array($schema['enum'])) {
            $nonNull = array_values(array_filter($schema['enum'], fn ($v) => $v !== null));

            return $nonNull[0] ?? null;
        }

        $type = $this->primarySchemaType($schema);

        if ($type === 'object' || isset($schema['properties'])) {
            $result = [];
            foreach ($schema['properties'] ?? [] as $propName => $propSchema) {
                $result[(string) $propName] = $this->generateExampleFromSchema(
                    $this->resolveSchema($propSchema),
                    (string) $propName,
                    $visitedRefs,
                );
            }

            return empty($result) ? new \stdClass() : $result;
        }

        if ($type === 'array') {
            $itemSchema = $this->resolveSchema($schema['items'] ?? ['type' => 'string']);
            if (isset($schema['maxItems']) && (int) $schema['maxItems'] === 0) {
                return [];
            }

            return [$this->generateExampleFromSchema($itemSchema, $fieldName, $visitedRefs)];
        }

        return $this->exampleForScalar($schema, $fieldName);
    }

    /**
     * @param  array<string, mixed>  $schema
     */
    private function exampleForScalar(array $schema, string $fieldName = ''): mixed
    {
        if (array_key_exists('const', $schema)) {
            return $schema['const'];
        }
        if (array_key_exists('default', $schema)) {
            return $schema['default'];
        }
        if (! empty($schema['enum']) && is_array($schema['enum'])) {
            $nonNull = array_values(array_filter($schema['enum'], fn ($v) => $v !== null));

            return $nonNull[0] ?? '';
        }

        $type = $this->primarySchemaType($schema);
        $format = (string) ($schema['format'] ?? '');
        $lowerName = strtolower($fieldName);

        if ($type === 'boolean') {
            return true;
        }
        if ($type === 'integer') {
            $min = (int) ($schema['minimum'] ?? 1);

            return max(1, $min);
        }
        if ($type === 'number') {
            $min = (float) ($schema['minimum'] ?? 10.0);

            return $min > 1 ? $min : 100.5;
        }

        if ($format === 'email' || str_contains($lowerName, 'email')) {
            return 'user@example.com';
        }
        if ($format === 'date' || str_contains($lowerName, 'deadline') || str_ends_with($lowerName, '_date')) {
            return '2026-12-31';
        }
        if ($format === 'date-time' || str_ends_with($lowerName, '_at')) {
            return '2026-12-31T12:00:00Z';
        }
        if ($format === 'uuid') {
            return '550e8400-e29b-41d4-a716-446655440000';
        }
        if ($format === 'uri' || $format === 'url' || str_contains($lowerName, 'url')) {
            return 'https://example.com';
        }
        if ($lowerName === 'ar') {
            return 'نص تجريبي';
        }
        if ($lowerName === 'en') {
            return 'Sample text';
        }
        if (str_contains($lowerName, 'mobile') || str_contains($lowerName, 'phone')) {
            return '+201000000000';
        }
        if (str_contains($lowerName, 'password')) {
            return 'Password@123';
        }
        if ($lowerName === 'country_code') {
            return '+20';
        }
        if ($lowerName === 'iso_code') {
            return 'EG';
        }

        $minLength = (int) ($schema['minLength'] ?? 0);
        $value = $fieldName !== '' ? 'sample_'.$lowerName : 'sample';
        if ($minLength > strlen($value)) {
            $value = str_pad($value, $minLength, 'x');
        }

        return $value;
    }

    /**
     * @param  array<string, mixed>  $schema
     * @return array<string, mixed>
     */
    private function resolveSchema(mixed $schema): array
    {
        if (! is_array($schema)) {
            return [];
        }

        if (isset($schema['$ref']) && is_string($schema['$ref'])) {
            $refName = Str::afterLast($schema['$ref'], '/');
            if (isset($this->schemas[$refName]) && is_array($this->schemas[$refName])) {
                return array_merge($this->schemas[$refName], Arr::except($schema, ['$ref']));
            }
        }

        return $schema;
    }

    /**
     * @param  array<string, mixed>  $schema
     */
    private function primarySchemaType(array $schema): string
    {
        $type = $schema['type'] ?? 'string';
        if (is_array($type)) {
            $nonNull = array_values(array_filter($type, fn ($t) => $t !== 'null'));

            return (string) ($nonNull[0] ?? 'string');
        }

        return (string) $type;
    }

    private function convertPathToPostman(string $rawPath): string
    {
        return (string) preg_replace('/\{([^}]+)\}/', ':$1', $rawPath);
    }

    private function buildRequestMatchKey(string $method, string $rawPath): string
    {
        $normalized = preg_replace('/\{[^}]+\}|:[^\/]+/', '{param}', '/'.ltrim($rawPath, '/'));

        return strtoupper($method).' '.$normalized;
    }

    /**
     * @param  array<int, array<string, mixed>>  $items
     * @return array<string, array<string, mixed>>
     */
    private function indexExistingRequests(array $items): array
    {
        $indexed = [];

        foreach ($items as $item) {
            if (! is_array($item)) {
                continue;
            }

            if (isset($item['item']) && is_array($item['item'])) {
                $indexed = array_merge($indexed, $this->indexExistingRequests($item['item']));
                continue;
            }

            if (isset($item['request']['method'], $item['request']['url'])) {
                $method = strtoupper((string) $item['request']['method']);
                $rawUrl = is_array($item['request']['url'])
                    ? (string) ($item['request']['url']['raw'] ?? '')
                    : (string) $item['request']['url'];

                $pathPart = Str::before(Str::after($rawUrl, '{{base_url}}'), '?');
                if ($pathPart === $rawUrl && str_contains($rawUrl, '://')) {
                    $pathPart = (string) (parse_url($rawUrl, PHP_URL_PATH) ?: '');
                }

                $key = $this->buildRequestMatchKey($method, $pathPart);
                $indexed[$key] = $item;
            }
        }

        return $indexed;
    }

    /**
     * @param  array<string, mixed>  $operation
     */
    private function resolveOperationName(string $method, string $rawPath, array $operation): string
    {
        $summary = trim((string) ($operation['summary'] ?? ''));
        if ($summary !== '' && ! str_starts_with($summary, 'index()')) {
            return $summary;
        }

        if (! empty($operation['operationId'])) {
            $parts = explode('.', (string) $operation['operationId']);
            $action = preg_replace('/\d+$/', '', (string) end($parts)) ?: '';
            if ($action !== '') {
                $humanAction = Str::headline($action);

                return "{$humanAction} ({$method} {$rawPath})";
            }
        }

        return "{$method} {$rawPath}";
    }

    /**
     * @param  array<string, mixed>  $folders
     * @param  array<string, mixed>  $item
     */
    private function insertIntoTagFolder(array &$folders, string $tag, array $item): void
    {
        $parts = array_values(array_filter(array_map('trim', explode('/', $tag))));
        if (count($parts) >= 2) {
            $parent = $parts[0];
            $child = implode(' / ', array_slice($parts, 1));
            $folders[$parent]['name'] = $parent;
            $folders[$parent]['children'][$child]['name'] = $child;
            $folders[$parent]['children'][$child]['items'][] = $item;

            return;
        }

        $name = $parts[0] ?? 'General';
        $folders[$name]['name'] = $name;
        $folders[$name]['items'][] = $item;
    }

    /**
     * @param  array<string, mixed>  $folders
     * @return array<int, array<string, mixed>>
     */
    private function finalizeFolderTree(array $folders): array
    {
        $result = [];

        foreach ($folders as $folder) {
            $entry = [
                'name' => $folder['name'],
                'item' => $folder['items'] ?? [],
            ];

            if (! empty($folder['children'])) {
                foreach ($folder['children'] as $child) {
                    $entry['item'][] = [
                        'name' => $child['name'],
                        'item' => $child['items'] ?? [],
                    ];
                }
            }

            $result[] = $entry;
        }

        return $result;
    }
}
