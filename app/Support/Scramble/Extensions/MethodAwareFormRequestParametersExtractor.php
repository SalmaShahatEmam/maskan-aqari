<?php

namespace App\Support\Scramble\Extensions;

use App\Models\User;
use Dedoc\Scramble\Attributes\SchemaName;
use Dedoc\Scramble\Diagnostics\DiagnosticsCollector;
use Dedoc\Scramble\Infer;
use Dedoc\Scramble\Support\Generator\TypeTransformer;
use Dedoc\Scramble\Support\OperationExtensions\ParameterExtractor\ParameterExtractor;
use Dedoc\Scramble\Support\OperationExtensions\ParameterExtractor\TypeBasedRulesDocumentationRetriever;
use Dedoc\Scramble\Support\OperationExtensions\RequestBodyExtension;
use Dedoc\Scramble\Support\OperationExtensions\RulesEvaluator\ComposedFormRequestRulesEvaluator;
use Dedoc\Scramble\Support\OperationExtensions\RulesExtractor\GeneratesParametersFromRules;
use Dedoc\Scramble\Support\OperationExtensions\RulesExtractor\ParametersExtractionResult;
use Dedoc\Scramble\Support\RouteInfo;
use Dedoc\Scramble\Support\SchemaClassDocReflector;
use Dedoc\Scramble\Support\Type\ObjectType;
use Dedoc\Scramble\Support\Type\Reference\MethodCallReferenceType;
use Illuminate\Http\Request;
use PhpParser\PrettyPrinter;
use ReflectionClass;
use ReflectionNamedType;
use ReflectionParameter;
use Throwable;

/**
 * Extracts FormRequest validation rules while:
 * 1) Separating component schemas by HTTP method when a FormRequest defines method-specific rules (e.g. postRules/putPatchRules).
 * 2) Supplying a transient User resolver for $request->user() during rules evaluation.
 */
class MethodAwareFormRequestParametersExtractor implements ParameterExtractor
{
    use GeneratesParametersFromRules;

    public function __construct(
        private PrettyPrinter $printer,
        private TypeTransformer $openApiTransformer,
        private DiagnosticsCollector $diagnostics,
    ) {}

    public function handle(RouteInfo $routeInfo, array $parameterExtractionResults): array
    {
        if (! $requestClassName = $this->getFormRequestClassName($routeInfo)) {
            return $parameterExtractionResults;
        }

        $parameterExtractionResults[] = $this->extractFormRequestParameters($requestClassName, $routeInfo);

        return $parameterExtractionResults;
    }

    public function extractFormRequestParameters(string $requestClassName, RouteInfo $routeInfo): ParametersExtractionResult
    {
        $classReflector = Infer\Reflector\ClassReflector::make($requestClassName);
        $reflection = $classReflector->getReflection();
        $phpDocReflector = SchemaClassDocReflector::createFromDocString($reflection->getDocComment() ?: '');

        $schemaNameAttr = ($reflection->getAttributes(SchemaName::class)[0] ?? null)?->newInstance();
        $schemaName = ($phpDocReflector->getTagValue('@ignoreSchema')->value ?? null) !== null
            ? null
            : ($schemaNameAttr ? ($schemaNameAttr->input ?? $schemaNameAttr->name) : $phpDocReflector->getSchemaName($requestClassName));

        if ($schemaName && $this->hasMethodSpecificRules($reflection) && in_array(strtolower($routeInfo->method), ['put', 'patch'], true)) {
            $schemaName .= 'Update';
        }

        $rules = $this->evaluateRulesSafely($requestClassName, $classReflector, $routeInfo);

        return new ParametersExtractionResult(
            parameters: $this->makeParameters(
                rules: $rules,
                typeTransformer: $this->openApiTransformer,
                rulesDocsRetriever: new TypeBasedRulesDocumentationRetriever(
                    $routeInfo->getScope(),
                    new MethodCallReferenceType(new ObjectType($requestClassName), 'rules', []),
                ),
                in: in_array(mb_strtolower($routeInfo->method), RequestBodyExtension::HTTP_METHODS_WITHOUT_REQUEST_BODY)
                    ? 'query'
                    : 'body',
            ),
            schemaName: $schemaName,
            description: $phpDocReflector->getDescription(),
            sourceClass: $requestClassName,
        );
    }

    private function evaluateRulesSafely(string $requestClassName, Infer\Reflector\ClassReflector $classReflector, RouteInfo $routeInfo): array
    {
        try {
            /** @var Request $request */
            $request = new $requestClassName;
            if (method_exists($request, 'setMethod')) {
                $request->setMethod(strtoupper($routeInfo->method));
            }
            if (method_exists($request, 'setUserResolver')) {
                $request->setUserResolver(static fn () => new User);
            }

            if (method_exists($request, 'rules')) {
                $rules = app()->call([$request, 'rules']);
                if (is_array($rules)) {
                    return $rules;
                }
            }
        } catch (Throwable) {
            // Fall back to Scramble's composed evaluator (AST + runtime diagnostics).
        }

        return (new ComposedFormRequestRulesEvaluator(
            $this->printer,
            $classReflector,
            $routeInfo->method,
            $this->diagnostics->forClass($requestClassName),
            $routeInfo,
        ))->handle();
    }

    private function hasMethodSpecificRules(ReflectionClass $reflection): bool
    {
        if ($reflection->hasMethod('postRules') || $reflection->hasMethod('putPatchRules')) {
            return true;
        }

        $method = $reflection->getMethod('rules');
        $fileName = $method->getFileName();
        if (! $fileName || ! is_file($fileName)) {
            return false;
        }

        $lines = array_slice(
            file($fileName) ?: [],
            $method->getStartLine() - 1,
            max(1, $method->getEndLine() - $method->getStartLine() + 1),
        );
        $source = implode('', $lines);

        return str_contains($source, 'getMethod(') || str_contains($source, 'isMethod(');
    }

    private function getFormRequestClassName(RouteInfo $routeInfo): ?string
    {
        if (! $reflectionAction = $routeInfo->reflectionAction()) {
            return null;
        }

        /** @var ReflectionParameter|null $requestParam */
        $requestParam = collect($reflectionAction->getParameters())->first(function (ReflectionParameter $param): bool {
            $type = $param->getType();
            if (! $type instanceof ReflectionNamedType || $type->isBuiltin()) {
                return false;
            }

            $className = $type->getName();

            return class_exists($className) && method_exists($className, 'rules');
        });

        if (! $requestParam) {
            return null;
        }

        $requestClassName = $requestParam->getType()->getName();
        $reflectionClass = new ReflectionClass($requestClassName);

        if (! $reflectionClass->isInstantiable() && app()->bound($requestClassName)) {
            $classInstance = app()->getBindings()[$requestClassName]['concrete'](app());
            $requestClassName = $classInstance::class;
        }

        return $requestClassName;
    }
}
