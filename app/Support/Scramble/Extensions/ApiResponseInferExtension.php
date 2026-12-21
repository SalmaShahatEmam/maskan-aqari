<?php

namespace App\Support\Scramble\Extensions;

use App\Http\Controllers\Controller;
use App\Support\Scramble\ControllerMetadataResolver;
use App\Traits\ApiResponseTrait;
use Dedoc\Scramble\Infer\Extensions\Event\MethodCallEvent;
use Dedoc\Scramble\Infer\Extensions\MethodReturnTypeExtension;
use Dedoc\Scramble\Support\Type\ArrayItemType_;
use Dedoc\Scramble\Support\Type\ArrayType;
use Dedoc\Scramble\Support\Type\Generic;
use Dedoc\Scramble\Support\Type\KeyedArrayType;
use Dedoc\Scramble\Support\Type\Literal\LiteralIntegerType;
use Dedoc\Scramble\Support\Type\MixedType;
use Dedoc\Scramble\Support\Type\ObjectType;
use Dedoc\Scramble\Support\Type\StringType;
use Dedoc\Scramble\Support\Type\Type;
use Dedoc\Scramble\Support\Type\UnknownType;
use Illuminate\Http\JsonResponse;

/**
 * Infers the project's { status, message, data, errors } response envelope
 * for ApiResponseTrait and BaseApiController helper calls without changing controllers.
 */
class ApiResponseInferExtension implements MethodReturnTypeExtension
{
    private const ERROR_STATUS_MAP = [
        'errorWrongArgs' => 400,
        'errorUnauthorized' => 401,
        'errorForbidden' => 403,
        'errorNotFound' => 404,
        'errorInternalError' => 500,
        'errorUnknown' => 500,
        'respondWithError' => 400,
        'respondWithErrors' => 400,
    ];

    public function shouldHandle(ObjectType $type): bool
    {
        if (! class_exists($type->name)) {
            return false;
        }

        return $type->isInstanceOf(Controller::class)
            || in_array(ApiResponseTrait::class, class_uses_recursive($type->name), true);
    }

    public function getMethodReturnType(MethodCallEvent $event): ?Type
    {
        if ($event->name === 'respondWithSuccess') {
            $dataType = $event->getArg('data', 1, self::emptyObjectType());

            if ($dataType instanceof UnknownType || ($dataType instanceof ArrayType && $dataType->key instanceof UnknownType)) {
                $dataType = self::emptyObjectType();
            }

            return $this->envelopeResponse(200, $dataType);
        }

        if ($event->name === 'respondWithBoolean') {
            return $this->envelopeResponse(200, self::emptyObjectType());
        }

        if ($event->name === 'respondWithModelData') {
            $dataType = $event->getArg('model', 0, self::emptyObjectType());
            $statusArg = $event->getArg('statusCode', 1);
            $statusCode = $statusArg instanceof LiteralIntegerType ? $statusArg->value : 200;

            return $this->envelopeResponse($statusCode, $dataType);
        }

        if ($event->name === 'respondWithJson') {
            $dataType = $event->getArg('data', 0, self::emptyObjectType());
            $statusArg = $event->getArg('statusCode', 1, new LiteralIntegerType(200));
            $statusCode = $statusArg instanceof LiteralIntegerType ? $statusArg->value : 200;

            return new Generic(JsonResponse::class, [
                $dataType,
                new LiteralIntegerType($statusCode),
                new ArrayType,
            ]);
        }

        if ($event->name === 'respondWithArray') {
            $arg = $event->getArg('data', 0);
            $statusCode = 200;
            $dataType = self::emptyObjectType();

            if ($arg instanceof KeyedArrayType) {
                $hasExplicitDataKey = false;
                foreach ($arg->items as $item) {
                    if ($item->key === 'status' && $item->value instanceof LiteralIntegerType) {
                        $statusCode = $item->value->value;
                    }
                    if ($item->key === 'data') {
                        $hasExplicitDataKey = true;
                        $dataType = $item->value;
                    }
                }

                if (! $hasExplicitDataKey && count($arg->items) > 0) {
                    $dataType = self::emptyObjectType();
                }
            }

            return $this->envelopeResponse($statusCode, $dataType);
        }

        if ($event->name === 'respondWithModel') {
            $statusArg = $event->getArg('statusCode', 1);
            $statusCode = $statusArg instanceof LiteralIntegerType ? $statusArg->value : 200;
            $resourceClass = ControllerMetadataResolver::resolveModelResourceClass($event->getInstance()->name);
            $dataType = $resourceClass
                ? new ObjectType($resourceClass)
                : self::emptyObjectType();

            return $this->envelopeResponse($statusCode, $dataType);
        }

        if ($event->name === 'respondWithCollection') {
            $statusArg = $event->getArg('statusCode', 1);
            $statusCode = $statusArg instanceof LiteralIntegerType ? $statusArg->value : 200;
            $resourceClass = ControllerMetadataResolver::resolveModelResourceClass($event->getInstance()->name);

            $dataType = $resourceClass
                ? JsonResponseDataInferExtension::paginatedCollectionType($resourceClass, $statusCode)
                : self::emptyObjectType();

            return $this->envelopeResponse($statusCode, $dataType);
        }

        if (isset(self::ERROR_STATUS_MAP[$event->name])) {
            $statusCode = self::ERROR_STATUS_MAP[$event->name];
            if ($event->name === 'respondWithErrors') {
                $statusArg = $event->getArg('statusCode', 1);
                if ($statusArg instanceof LiteralIntegerType) {
                    $statusCode = $statusArg->value;
                }
            }

            $errorsType = new KeyedArrayType([
                new ArrayItemType_('message', new ArrayType(value: new StringType)),
            ], isList: false);

            return $this->envelopeResponse($statusCode, self::emptyObjectType(), $errorsType);
        }

        return null;
    }

    public static function emptyObjectType(): ArrayType
    {
        return new ArrayType(key: new StringType, value: new MixedType);
    }

    private function envelopeResponse(int $statusCode, Type $dataType, ?Type $errorsType = null): Generic
    {
        $envelope = new KeyedArrayType([
            new ArrayItemType_('status', new LiteralIntegerType($statusCode)),
            new ArrayItemType_('message', new StringType),
            new ArrayItemType_('data', $dataType),
            new ArrayItemType_('errors', $errorsType ?? self::emptyObjectType()),
        ], isList: false);

        return new Generic(JsonResponse::class, [
            $envelope,
            new LiteralIntegerType($statusCode),
            new ArrayType,
        ]);
    }
}
