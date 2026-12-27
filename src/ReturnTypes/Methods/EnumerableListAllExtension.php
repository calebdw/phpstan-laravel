<?php

declare(strict_types=1);

namespace CalebDW\PhpstanLaravel\ReturnTypes\Methods;

use Illuminate\Database\Eloquent\Collection as EloquentCollection;
use Illuminate\Support\Collection;
use Illuminate\Support\Enumerable;
use Illuminate\Support\LazyCollection;
use PhpParser\Node\Expr\MethodCall;
use PhpParser\Node\Identifier;
use PHPStan\Analyser\Scope;
use PHPStan\DependencyInjection\AutowiredService;
use PHPStan\Reflection\MethodReflection;
use PHPStan\Type\Accessory\AccessoryArrayListType;
use PHPStan\Type\ArrayType;
use PHPStan\Type\DynamicMethodReturnTypeExtension;
use PHPStan\Type\IntegerType;
use PHPStan\Type\Type;
use PHPStan\Type\TypeCombinator;
use PHPStan\Type\TypeUtils;

use function in_array;

#[AutowiredService]
final class EnumerableListAllExtension implements DynamicMethodReturnTypeExtension
{
    public function getClass(): string
    {
        return Enumerable::class;
    }

    public function isMethodSupported(MethodReflection $methodReflection): bool
    {
        return $methodReflection->getName() === 'all';
    }

    public function getTypeFromMethodCall(MethodReflection $methodReflection, MethodCall $methodCall, Scope $scope): Type|null
    {
        if (
            ! $methodCall->var instanceof MethodCall
            || ! $methodCall->var->name instanceof Identifier
            || ! in_array($methodCall->var->name->toLowerString(), ['values', 'keys'], true)
        ) {
            return null;
        }

        $collection = $scope->getType($methodCall->var);

        if (
            ! $this->isFrameworkMethod($scope->getType($methodCall->var->var), $methodCall->var->name->toLowerString(), $scope)
            || ! $this->isFrameworkMethod($collection, 'all', $scope)
        ) {
            return null;
        }

        $array = new ArrayType(new IntegerType(), $collection->getIterableValueType());

        return TypeCombinator::intersect($array, new AccessoryArrayListType());
    }

    private function isFrameworkMethod(Type $type, string $name, Scope $scope): bool
    {
        foreach (TypeUtils::flattenTypes($type) as $member) {
            if (
                ! $member->hasMethod($name)->yes()
                || ! in_array($member->getMethod($name, $scope)->getDeclaringClass()->getName(), [
                    Collection::class,
                    EloquentCollection::class,
                    LazyCollection::class,
                    Enumerable::class,
                ], true)
            ) {
                return false;
            }
        }

        return true;
    }
}
