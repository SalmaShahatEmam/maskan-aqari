<?php

namespace App\Support\Scramble;

use App\Http\Controllers\Api\BaseApiController;
use App\Repositories\Contracts\BaseContract;
use Dedoc\Scramble\Infer\Reflector\ClassReflector;
use Dedoc\Scramble\Infer\Services\FileNameResolver;
use Dedoc\Scramble\Support\Helpers\JsonResourceHelper;
use Dedoc\Scramble\Support\Type\ObjectType;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\Str;
use PhpParser\Node\Expr\ClassConstFetch;
use PhpParser\Node\Expr\StaticCall;
use PhpParser\Node\Identifier;
use PhpParser\Node\Name;
use PhpParser\NodeFinder;
use RecursiveDirectoryIterator;
use RecursiveIteratorIterator;
use ReflectionClass;
use ReflectionNamedType;
use Throwable;

/**
 * Resolves controller resource, repository model, filter, and relation metadata
 * for Scramble without instantiating controllers or triggering database queries.
 */
class ControllerMetadataResolver
{
    /** @var array<class-string, class-string<JsonResource>|null> */
    private static array $resourceClassCache = [];

    /** @var array<class-string, class-string<Model>|null> */
    private static array $modelClassCache = [];

    private static bool $resourceMappingsRegistered = false;

    /**
     * Pre-populate Scramble's JsonResource-to-Model map for nested Resource namespaces
     * (e.g. App\Http\Resources\Api\V1\Dashboard\ItemResource -> App\Models\Item).
     */
    public static function registerResourceModelMappings(): void
    {
        if (self::$resourceMappingsRegistered) {
            return;
        }

        self::$resourceMappingsRegistered = true;

        $resourcesPath = app_path('Http/Resources');
        if (! is_dir($resourcesPath)) {
            return;
        }

        $explicitMap = [
            'UserClientResource' => 'App\\Models\\User',
            'ClientResource' => 'App\\Models\\User',
            'AdminResource' => 'App\\Models\\User',
            'CompanyEmployeeResource' => 'App\\Models\\User',
            'ProjectResourcesResource' => 'App\\Models\\ProjectResources',
            'MessageResource' => 'App\\Models\\ChatMessage',
        ];

        $iterator = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($resourcesPath));
        foreach ($iterator as $file) {
            if (! $file->isFile() || $file->getExtension() !== 'php') {
                continue;
            }

            $relativePath = Str::after($file->getPathname(), app_path().DIRECTORY_SEPARATOR);
            $className = 'App\\'.str_replace(['/', '\\', '.php'], ['\\', '\\', ''], $relativePath);

            if (! class_exists($className) || ! is_a($className, JsonResource::class, true)) {
                continue;
            }

            if (isset(JsonResourceHelper::$jsonResourcesModelTypesCache[$className])) {
                continue;
            }

            $reflection = new ReflectionClass($className);
            $docComment = $reflection->getDocComment() ?: '';
            if (Str::contains($docComment, ['@mixin', '@property'])) {
                continue;
            }

            $baseName = class_basename($className);
            $candidateModel = $explicitMap[$baseName]
                ?? 'App\\Models\\'.Str::replaceLast('Resource', '', $baseName);

            if (class_exists($candidateModel) && is_a($candidateModel, Model::class, true)) {
                JsonResourceHelper::$jsonResourcesModelTypesCache[$className] = new ObjectType($candidateModel);
            }
        }
    }

    /**
     * Resolve the JsonResource class configured via parent::__construct(..., Resource::class)
     * on a BaseApiController subclass.
     *
     * @return class-string<JsonResource>|null
     */
    public static function resolveModelResourceClass(string $controllerClass): ?string
    {
        if (array_key_exists($controllerClass, self::$resourceClassCache)) {
            return self::$resourceClassCache[$controllerClass];
        }

        if (! class_exists($controllerClass) || ! is_a($controllerClass, BaseApiController::class, true)) {
            return self::$resourceClassCache[$controllerClass] = null;
        }

        try {
            $reflector = ClassReflector::make($controllerClass);
            $constructorMethod = $reflector->getMethod('__construct');
            $astNode = $constructorMethod->getAstNode();

            if ($astNode) {
                $nameResolver = new FileNameResolver($reflector->getNameContext());
                $staticCalls = (new NodeFinder)->findInstanceOf($astNode, StaticCall::class);

                foreach ($staticCalls as $call) {
                    if (
                        $call->class instanceof Name
                        && strtolower($call->class->toString()) === 'parent'
                        && $call->name instanceof Identifier
                        && $call->name->name === '__construct'
                    ) {
                        $resourceArg = $call->args[1]->value ?? null;
                        if (
                            $resourceArg instanceof ClassConstFetch
                            && $resourceArg->class instanceof Name
                            && $resourceArg->name instanceof Identifier
                            && $resourceArg->name->name === 'class'
                        ) {
                            $resolved = $nameResolver($resourceArg->class->toString());
                            if (class_exists($resolved) && is_a($resolved, JsonResource::class, true)) {
                                return self::$resourceClassCache[$controllerClass] = $resolved;
                            }
                        }
                    }
                }
            }
        } catch (Throwable) {
            // Fall through to naming convention lookup.
        }

        $baseName = Str::replaceLast('Controller', '', class_basename($controllerClass));
        foreach ([
            "App\\Http\\Resources\\Api\\V1\\Dashboard\\{$baseName}Resource",
            "App\\Http\\Resources\\Api\\V1\\Client\\{$baseName}Resource",
            "App\\Http\\Resources\\Api\\{$baseName}Resource",
        ] as $candidate) {
            if (class_exists($candidate) && is_a($candidate, JsonResource::class, true)) {
                return self::$resourceClassCache[$controllerClass] = $candidate;
            }
        }

        return self::$resourceClassCache[$controllerClass] = null;
    }

    /**
     * Resolve the Eloquent Model class associated with a controller via its Repository Contract
     * or associated JsonResource.
     *
     * @return class-string<Model>|null
     */
    public static function resolveModelClass(string $controllerClass): ?string
    {
        if (array_key_exists($controllerClass, self::$modelClassCache)) {
            return self::$modelClassCache[$controllerClass];
        }

        if (! class_exists($controllerClass)) {
            return self::$modelClassCache[$controllerClass] = null;
        }

        try {
            $reflection = new ReflectionClass($controllerClass);
            $constructor = $reflection->getConstructor();

            if ($constructor) {
                foreach ($constructor->getParameters() as $parameter) {
                    $type = $parameter->getType();
                    if (! $type instanceof ReflectionNamedType || $type->isBuiltin()) {
                        continue;
                    }

                    $paramClass = $type->getName();
                    if (! is_a($paramClass, BaseContract::class, true)) {
                        continue;
                    }

                    $concreteClass = self::resolveBoundConcreteClass($paramClass);
                    if ($concreteClass && class_exists($concreteClass)) {
                        $concreteReflection = new ReflectionClass($concreteClass);
                        foreach ($concreteReflection->getConstructor()?->getParameters() ?? [] as $repoParam) {
                            $repoType = $repoParam->getType();
                            if (
                                $repoType instanceof ReflectionNamedType
                                && ! $repoType->isBuiltin()
                                && is_a($repoType->getName(), Model::class, true)
                            ) {
                                return self::$modelClassCache[$controllerClass] = $repoType->getName();
                            }
                        }
                    }
                }
            }
        } catch (Throwable) {
            // Fall through to model name convention.
        }

        $baseName = Str::replaceLast('Controller', '', class_basename($controllerClass));
        $candidateModel = "App\\Models\\{$baseName}";

        return self::$modelClassCache[$controllerClass] = (
            class_exists($candidateModel) && is_a($candidateModel, Model::class, true)
                ? $candidateModel
                : null
        );
    }

    /**
     * Read $filters, $definedRelations, and $casts from a Model class without running constructor queries.
     *
     * @param  class-string<Model>  $modelClass
     * @return array{filters: array<int, string>, relations: array<int, string>, casts: array<string, string>}
     */
    public static function getModelMetadata(string $modelClass): array
    {
        $reflection = new ReflectionClass($modelClass);
        $defaults = $reflection->getDefaultProperties();

        return [
            'filters' => array_values(array_filter((array) ($defaults['filters'] ?? []), 'is_string')),
            'relations' => array_values(array_filter((array) ($defaults['definedRelations'] ?? []), 'is_string')),
            'casts' => is_array($defaults['casts'] ?? null) ? $defaults['casts'] : [],
        ];
    }

    private static function resolveBoundConcreteClass(string $contractClass): ?string
    {
        $bindings = app()->getBindings();
        if (isset($bindings[$contractClass]['concrete'])) {
            $concrete = $bindings[$contractClass]['concrete'];
            if (is_string($concrete) && class_exists($concrete)) {
                return $concrete;
            }
        }

        $candidate = Str::of($contractClass)
            ->replace('\\Contracts\\', '\\Concretes\\')
            ->replaceLast('Contract', 'Concrete')
            ->toString();

        return class_exists($candidate) ? $candidate : null;
    }
}
