<?php

declare(strict_types=1);

namespace CalebDW\PhpstanLaravel\ReturnTypes\Methods;

use CalebDW\PhpstanLaravel\Support\CallHelper;
use CalebDW\PhpstanLaravel\Support\ResourceHelper;
use Illuminate\Database\Eloquent\Model;
use PhpParser\Node\Expr\MethodCall;
use PHPStan\Analyser\Scope;
use PHPStan\DependencyInjection\AutowiredService;
use PHPStan\Reflection\MethodReflection;
use PHPStan\Type\DynamicMethodReturnTypeExtension;
use PHPStan\Type\Type;
use PHPStan\Type\TypeCombinator;
use PHPStan\Type\TypeUtils;

#[AutowiredService]
final class ModelToResourceExtension implements DynamicMethodReturnTypeExtension
{
    public function __construct(
        private ResourceHelper $resourceHelper,
        private CallHelper $callHelper,
    ) {
    }

    public function getClass(): string
    {
        return Model::class;
    }

    public function isMethodSupported(MethodReflection $methodReflection): bool
    {
        return $methodReflection->getName() === 'toResource';
    }

    public function getTypeFromMethodCall(MethodReflection $methodReflection, MethodCall $methodCall, Scope $scope): Type|null
    {
        $argument     = $methodCall->getArg('resourceClass', 0);
        $argumentType = $argument === null ? null : $scope->getType($argument->value);
        $results      = [];

        foreach (TypeUtils::flattenTypes(TypeCombinator::removeNull($scope->getType($methodCall->var))) as $model) {
            $classes = $model->getObjectClassReflections();

            if ($classes === []) {
                $results[] = $this->callHelper->returnType($methodReflection, $methodCall, $scope);
            }

            foreach ($classes as $class) {
                if (! $class->hasMethod('toResource')) {
                    continue;
                }

                $method    = $class->getMethod('toResource', $scope);
                $fallback  = $this->callHelper->returnType($method, $methodCall, $scope);
                $results[] = $method->getDeclaringClass()->getName() === Model::class
                    ? $this->resourceHelper->resolveClassArgument(
                        $argumentType,
                        fn ($n) => $this->resourceHelper->resourceType($n),
                        fn () => $this->resourceHelper->defaultResource($class),
                        $fallback,
                    )
                    : $fallback;
            }
        }

        return $results === [] ? null : TypeCombinator::union(...$results);
    }
}
