<?php

namespace App\Support\Scramble\Extensions;

use Dedoc\Scramble\Extensions\OperationExtension;
use Dedoc\Scramble\Support\Generator\Operation;
use Dedoc\Scramble\Support\Generator\Parameter;
use Dedoc\Scramble\Support\Generator\Schema;
use Dedoc\Scramble\Support\Generator\Types\StringType;
use Dedoc\Scramble\Support\RouteInfo;

/**
 * Adds project-standard API request headers (Accept, Accept-Language, and conditional Api-Key)
 * based on active route middleware.
 */
class ApiHeadersOperationExtension extends OperationExtension
{
    public function handle(Operation $operation, RouteInfo $routeInfo): void
    {
        $middlewares = $routeInfo->route->gatherMiddleware();

        $existingHeaders = collect($operation->parameters)
            ->filter(fn ($p) => $p instanceof Parameter && $p->in === 'header')
            ->map(fn (Parameter $p) => strtolower($p->name))
            ->all();

        $headers = [];

        if (! in_array('accept', $existingHeaders, true)) {
            $headers[] = Parameter::make('Accept', 'header')
                ->setSchema(Schema::fromType((new StringType)->default('application/json')))
                ->description('Expected response media type.')
                ->example('application/json');
        }

        if ($this->hasMiddleware($middlewares, 'apilocale') && ! in_array('accept-language', $existingHeaders, true)) {
            $headers[] = Parameter::make('Accept-Language', 'header')
                ->setSchema(Schema::fromType((new StringType)->enum(['en', 'ar'])->default('en')))
                ->description('Response localization language.')
                ->example('en');
        }

        if ($this->hasMiddleware($middlewares, 'apikey') && ! in_array('api-key', $existingHeaders, true)) {
            $headers[] = Parameter::make('Api-Key', 'header')
                ->required(true)
                ->setSchema(Schema::fromType(new StringType))
                ->description('Application API key required by the apikey middleware.');
        }

        if (! empty($headers)) {
            $operation->addParameters($headers);
        }
    }

    private function hasMiddleware(array $middlewares, string $needle): bool
    {
        foreach ($middlewares as $middleware) {
            if (is_string($middleware) && ($middleware === $needle || str_starts_with($middleware, $needle.':'))) {
                return true;
            }
        }

        return false;
    }
}
