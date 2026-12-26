<?php

declare(strict_types=1);

namespace CalebDW\PhpstanLaravel\ReturnTypes\Methods;

use CalebDW\PhpstanLaravel\Support\ColumnHelper;
use CalebDW\PhpstanLaravel\Support\ModelHelper;
use Illuminate\Database\Eloquent\Model;
use PhpParser\Node\Expr\MethodCall;
use PHPStan\Analyser\Scope;
use PHPStan\DependencyInjection\AutowiredService;
use PHPStan\Reflection\MethodReflection;
use PHPStan\Type\DynamicMethodReturnTypeExtension;
use PHPStan\Type\ObjectType;
use PHPStan\Type\Type;
use PHPStan\Type\TypeCombinator;
use Throwable;

use function in_array;

#[AutowiredService]
final class ModelGetKeyExtension implements DynamicMethodReturnTypeExtension
{
    public function __construct(
        private ModelHelper $modelHelper,
        private ColumnHelper $columnHelper,
    ) {
    }

    public function getClass(): string
    {
        return Model::class;
    }

    public function isMethodSupported(MethodReflection $methodReflection): bool
    {
        return in_array($methodReflection->getName(), ['getKey', 'getRouteKey'], true);
    }

    public function getTypeFromMethodCall(MethodReflection $methodReflection, MethodCall $methodCall, Scope $scope): Type|null
    {
        $modelType = $scope->getType($methodCall->var);

        if ($methodReflection->getName() === 'getRouteKey') {
            // A model or trait that overrides getRouteKey() keeps its own return type.
            if ($methodReflection->getDeclaringClass()->getName() !== Model::class) {
                return null;
            }

            $type = $this->routeKeyType($modelType, $scope);

            return $type === null ? null : TypeCombinator::addNull($type);
        }

        return TypeCombinator::addNull($this->modelHelper->getModelKeyType($modelType));
    }

    /**
     * getRouteKey() reads the attribute that getRouteKeyName() names. That is
     * the primary key unless the model overrides it. Null when a member's
     * route key name or attribute type is not known.
     */
    private function routeKeyType(Type $modelType, Scope $scope): Type|null
    {
        $types = [];

        foreach ($modelType->getObjectClassReflections() as $classReflection) {
            $model = $this->modelHelper->getModelInstance($classReflection);

            if ($model === null) {
                return null;
            }

            try {
                $routeKeyName = $model->getRouteKeyName();
            } catch (Throwable) {
                return null;
            }

            if ($routeKeyName === $model->getKeyName()) {
                $types[] = $this->modelHelper->getModelKeyType(new ObjectType($classReflection->getName()));

                continue;
            }

            $type = $this->columnHelper->pluckFromType(new ObjectType($classReflection->getName()), [$routeKeyName], $scope);

            if ($type === null) {
                return null;
            }

            $types[] = $type;
        }

        return $types === [] ? null : TypeCombinator::union(...$types);
    }
}
