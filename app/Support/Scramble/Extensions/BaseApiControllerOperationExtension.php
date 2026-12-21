<?php

namespace App\Support\Scramble\Extensions;

use App\Http\Controllers\Api\BaseApiController;
use App\Support\Scramble\ControllerMetadataResolver;
use BackedEnum;
use Dedoc\Scramble\Extensions\OperationExtension;
use Dedoc\Scramble\Support\Generator\Operation;
use Dedoc\Scramble\Support\Generator\Parameter;
use Dedoc\Scramble\Support\Generator\Response;
use Dedoc\Scramble\Support\Generator\Schema;
use Dedoc\Scramble\Support\Generator\Types\ArrayType as OpenApiArrayType;
use Dedoc\Scramble\Support\Generator\Types\BooleanType as OpenApiBooleanType;
use Dedoc\Scramble\Support\Generator\Types\IntegerType as OpenApiIntegerType;
use Dedoc\Scramble\Support\Generator\Types\NumberType as OpenApiNumberType;
use Dedoc\Scramble\Support\Generator\Types\ObjectType as OpenApiObjectType;
use Dedoc\Scramble\Support\Generator\Types\StringType as OpenApiStringType;
use Dedoc\Scramble\Support\Generator\Types\Type as OpenApiType;
use Dedoc\Scramble\Support\RouteInfo;
use Dedoc\Scramble\Support\Type\ArrayItemType_;
use Dedoc\Scramble\Support\Type\KeyedArrayType;
use Dedoc\Scramble\Support\Type\Literal\LiteralIntegerType;
use Dedoc\Scramble\Support\Type\StringType;
use Illuminate\Support\Str;

/**
 * Documents inherited BaseApiController::index() endpoints with pagination, sorting,
 * relation-loading, dynamic Model::$filters query parameters, and the wrapped Resource schema.
 */
class BaseApiControllerOperationExtension extends OperationExtension
{
    public function handle(Operation $operation, RouteInfo $routeInfo): void
    {
        ControllerMetadataResolver::registerResourceModelMappings();

        if (! $routeInfo->isClassBased()) {
            return;
        }

        $controllerClass = $routeInfo->className();
        if (! $controllerClass || ! is_a($controllerClass, BaseApiController::class, true)) {
            return;
        }

        $reflectionMethod = $routeInfo->reflectionMethod();
        if (! $reflectionMethod || $routeInfo->methodName() !== 'index') {
            return;
        }

        if ($reflectionMethod->getDeclaringClass()->getName() !== BaseApiController::class) {
            return;
        }

        $modelClass = ControllerMetadataResolver::resolveModelClass($controllerClass);
        $resourceClass = ControllerMetadataResolver::resolveModelResourceClass($controllerClass);

        $this->appendIndexQueryParameters($operation, $modelClass);

        if ($resourceClass) {
            $this->replaceIndexSuccessResponse($operation, $resourceClass);
        }
    }

    private function appendIndexQueryParameters(Operation $operation, ?string $modelClass): void
    {
        $existingQueryParams = collect($operation->parameters)
            ->filter(fn ($p) => $p instanceof Parameter && $p->in === 'query')
            ->map(fn (Parameter $p) => $p->name)
            ->all();

        $modelMeta = $modelClass
            ? ControllerMetadataResolver::getModelMetadata($modelClass)
            : ['filters' => [], 'relations' => [], 'casts' => []];

        $relationsDesc = 'Comma-separated relation names to eager load.';
        if (! empty($modelMeta['relations'])) {
            $relationsDesc .= ' Available: '.implode(', ', $modelMeta['relations']).'.';
        }

        $standardParams = [
            Parameter::make('page', 'query')
                ->setSchema(Schema::fromType((new OpenApiIntegerType)->default(1)))
                ->description('Page number for paginated results.')
                ->example(1),
            Parameter::make('limit', 'query')
                ->setSchema(Schema::fromType((new OpenApiIntegerType)->default(10)))
                ->description('Number of records per page.')
                ->example(10),
            Parameter::make('order', 'query')
                ->setSchema(Schema::fromType((new OpenApiBooleanType)->default(true)))
                ->description('Whether to apply ordering.')
                ->example(true),
            Parameter::make('orderBy', 'query')
                ->setSchema(Schema::fromType((new OpenApiStringType)->default('id')))
                ->description('Column name to sort by.')
                ->example('id'),
            Parameter::make('loadRelations', 'query')
                ->setSchema(Schema::fromType(new OpenApiStringType))
                ->description($relationsDesc),
        ];

        foreach ($modelMeta['filters'] as $filter) {
            if (in_array($filter, $existingQueryParams, true)) {
                continue;
            }

            $filterType = $this->inferFilterOpenApiType($filter, $modelMeta['casts']);
            $standardParams[] = Parameter::make($filter, 'query')
                ->setSchema(Schema::fromType($filterType))
                ->description("Filter results using model scope `{$filter}`.");
        }

        $toAdd = array_values(array_filter(
            $standardParams,
            fn (Parameter $param) => ! in_array($param->name, $existingQueryParams, true),
        ));

        if (! empty($toAdd)) {
            $operation->addParameters($toAdd);
        }
    }

    private function inferFilterOpenApiType(string $filter, array $casts): OpenApiType
    {
        $cast = $casts[$filter] ?? null;

        if (is_string($cast) && enum_exists($cast)) {
            if (is_a($cast, BackedEnum::class, true)) {
                return (new OpenApiStringType)->enum(array_map(fn (BackedEnum $c) => $c->value, $cast::cases()));
            }
        }

        if (is_string($cast)) {
            if (in_array($cast, ['bool', 'boolean'], true)) {
                return new OpenApiBooleanType;
            }
            if (in_array($cast, ['int', 'integer'], true)) {
                return new OpenApiIntegerType;
            }
            if (in_array($cast, ['float', 'double', 'real'], true) || Str::startsWith($cast, 'decimal:')) {
                return new OpenApiNumberType;
            }
        }

        if ($filter === 'id' || Str::endsWith($filter, '_id')) {
            return new OpenApiIntegerType;
        }
        if (Str::startsWith($filter, 'is_')) {
            return new OpenApiBooleanType;
        }
        if (Str::startsWith($filter, ['min_', 'max_'])) {
            return new OpenApiNumberType;
        }

        return new OpenApiStringType;
    }

    private function replaceIndexSuccessResponse(Operation $operation, string $resourceClass): void
    {
        $collectionType = JsonResponseDataInferExtension::paginatedCollectionType($resourceClass, 200);

        $envelopeType = new KeyedArrayType([
            new ArrayItemType_('status', new LiteralIntegerType(200)),
            new ArrayItemType_('message', new StringType),
            new ArrayItemType_('data', $collectionType),
            new ArrayItemType_('errors', ApiResponseInferExtension::emptyObjectType()),
        ], isList: false);

        $responseSchema = Schema::fromType($this->openApiTransformer->transform($envelopeType));

        $successResponse = Response::make(200)
            ->setDescription('Paginated listing of `'.class_basename($resourceClass).'`')
            ->setContent('application/json', $responseSchema);

        $otherResponses = array_values(array_filter(
            $operation->responses ?? [],
            fn ($resp) => ! ($resp instanceof Response && $resp->code === 200),
        ));

        $operation->responses = [$successResponse, ...$otherResponses];
    }
}
