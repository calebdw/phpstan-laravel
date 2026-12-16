<?php

declare(strict_types=1);

namespace CalebDW\PhpstanLaravel\ReturnTypes\Methods;

use CalebDW\PhpstanLaravel\Support\ResourceHelper;
use Illuminate\Database\Eloquent\Model;
use PhpParser\Node\Expr\MethodCall;
use PHPStan\Analyser\Scope;
use PHPStan\DependencyInjection\AutowiredService;
use PHPStan\Reflection\ClassReflection;
use PHPStan\Reflection\ExtendedMethodReflection;
use PHPStan\Reflection\MethodReflection;
use PHPStan\Reflection\ParametersAcceptorSelector;
use PHPStan\Type\DynamicMethodReturnTypeExtension;
use PHPStan\Type\Type;
use PHPStan\Type\TypeCombinator;
use PHPStan\Type\TypeUtils;

#[AutowiredService]
final class ModelToResourceExtension implements DynamicMethodReturnTypeExtension
{
    public function __construct(private ResourceHelper $resourceHelper)
    {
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

        foreach (TypeUtils::flattenTypes($scope->getType($methodCall->var)) as $model) {
            $classes = $model->getObjectClassReflections();

            if ($classes === []) {
                $results[] = $this->declaredReturn($methodReflection, $methodCall, $scope);
            }

            foreach ($classes as $class) {
                $method    = $class->getMethod('toResource', $scope);
                $fallback  = $this->declaredReturn($method, $methodCall, $scope);
                $results[] = $method->getDeclaringClass()->getName() === Model::class
                    ? $this->modelResource($class, $argumentType, $fallback)
                    : $fallback;
            }
        }

        return $results === [] ? null : TypeCombinator::union(...$results);
    }

    private function declaredReturn(MethodReflection $method, MethodCall $call, Scope $scope): Type
    {
        return ParametersAcceptorSelector::selectFromArgs(
            $scope,
            $call->getArgs(),
            $method->getVariants(),
            $method instanceof ExtendedMethodReflection ? $method->getNamedArgumentsVariants() : null,
        )->getReturnType();
    }

    private function modelResource(ClassReflection $model, Type|null $argument, Type $fallback): Type
    {
        $results  = [];
        $discover = $argument === null;

        if ($argument !== null) {
            foreach (TypeUtils::flattenTypes($argument) as $type) {
                if ($type->isNull()->yes()) {
                    $discover = true;
                    continue;
                }

                $strings = $type->getConstantStrings();

                if ($strings === []) {
                    $classes = $type->isClassString()->yes() ? $type->getClassStringObjectType()->getObjectClassReflections() : [];

                    if ($classes === []) {
                        $results[] = $fallback;
                    }

                    foreach ($classes as $class) {
                        $results[] = $this->resourceHelper->resourceType($class->getName()) ?? $fallback;
                    }

                    continue;
                }

                foreach ($strings as $string) {
                    $results[] = $this->resourceHelper->resourceType($string->getValue()) ?? $fallback;
                }
            }
        }

        if ($discover) {
            $results[] = $this->resourceHelper->defaultResource($model) ?? $fallback;
        }

        return $results === [] ? $fallback : TypeCombinator::union(...$results);
    }
}
