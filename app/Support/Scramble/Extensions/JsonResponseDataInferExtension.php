<?php

namespace App\Support\Scramble\Extensions;

use Dedoc\Scramble\Infer\Extensions\Event\MethodCallEvent;
use Dedoc\Scramble\Infer\Extensions\MethodReturnTypeExtension;
use Dedoc\Scramble\Support\Type\ArrayItemType_;
use Dedoc\Scramble\Support\Type\ArrayType;
use Dedoc\Scramble\Support\Type\BooleanType;
use Dedoc\Scramble\Support\Type\Generic;
use Dedoc\Scramble\Support\Type\IntegerType;
use Dedoc\Scramble\Support\Type\KeyedArrayType;
use Dedoc\Scramble\Support\Type\Literal\LiteralIntegerType;
use Dedoc\Scramble\Support\Type\NullType;
use Dedoc\Scramble\Support\Type\ObjectType;
use Dedoc\Scramble\Support\Type\StringType;
use Dedoc\Scramble\Support\Type\Type;
use Dedoc\Scramble\Support\Type\Union;
use Dedoc\Scramble\Support\TypeManagers\ResourceCollectionTypeManager;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Resources\Json\PaginatedResourceResponse;
use Illuminate\Http\Resources\Json\ResourceResponse;
use Symfony\Component\HttpFoundation\JsonResponse;

/**
 * Preserves the wrapped payload type when calling JsonResponse::getData(),
 * e.g. OrderResource::collection($orders)->response()->getData(true).
 */
class JsonResponseDataInferExtension implements MethodReturnTypeExtension
{
    public function shouldHandle(ObjectType $type): bool
    {
        return $type->isInstanceOf(JsonResponse::class);
    }

    public function getMethodReturnType(MethodCallEvent $event): ?Type
    {
        if ($event->name !== 'getData') {
            return null;
        }

        $instance = $event->getInstance();
        if (! $instance instanceof Generic || ! isset($instance->templateTypes[0])) {
            return null;
        }

        $payload = $instance->templateTypes[0];

        if ($payload instanceof Generic && $payload->isInstanceOf(PaginatedResourceResponse::class)) {
            $collection = $payload->templateTypes[0] ?? null;
            if ($collection instanceof ObjectType) {
                $collected = (new ResourceCollectionTypeManager($collection, $event->scope->index))->getCollectedType();
                if ($collected instanceof ObjectType) {
                    return self::paginatedCollectionType($collected->name);
                }
            }
        }

        if ($payload instanceof Generic && $payload->isInstanceOf(ResourceResponse::class)) {
            $inner = $payload->templateTypes[0] ?? null;
            if ($inner instanceof Generic && $inner->isInstanceOf(AnonymousResourceCollection::class)) {
                $collected = (new ResourceCollectionTypeManager($inner, $event->scope->index))->getCollectedType();
                if ($collected instanceof ObjectType) {
                    return self::paginatedCollectionType($collected->name);
                }
            }

            if ($inner instanceof ObjectType) {
                return $inner;
            }
        }

        return $payload;
    }

    /**
     * Build a Scramble KeyedArrayType representing Laravel's paginated Resource response payload.
     */
    public static function paginatedCollectionType(string $resourceClass, ?int $additionalStatus = null): KeyedArrayType
    {
        $nullableString = new Union([new StringType, new NullType]);
        $nullableInt = new Union([new IntegerType, new NullType]);

        $items = [
            new ArrayItemType_('data', new ArrayType(value: new ObjectType($resourceClass))),
            new ArrayItemType_('links', new KeyedArrayType([
                new ArrayItemType_('first', $nullableString),
                new ArrayItemType_('last', $nullableString),
                new ArrayItemType_('prev', $nullableString),
                new ArrayItemType_('next', $nullableString),
            ], isList: false)),
            new ArrayItemType_('meta', new KeyedArrayType([
                new ArrayItemType_('current_page', new IntegerType),
                new ArrayItemType_('from', $nullableInt),
                new ArrayItemType_('last_page', new IntegerType),
                new ArrayItemType_('links', new ArrayType(value: new KeyedArrayType([
                    new ArrayItemType_('url', $nullableString),
                    new ArrayItemType_('label', new StringType),
                    new ArrayItemType_('active', new BooleanType),
                ], isList: false))),
                new ArrayItemType_('path', new StringType),
                new ArrayItemType_('per_page', new IntegerType),
                new ArrayItemType_('to', $nullableInt),
                new ArrayItemType_('total', new IntegerType),
            ], isList: false)),
        ];

        if ($additionalStatus !== null) {
            $items[] = new ArrayItemType_('status', new LiteralIntegerType($additionalStatus));
        }

        return new KeyedArrayType($items, isList: false);
    }
}
