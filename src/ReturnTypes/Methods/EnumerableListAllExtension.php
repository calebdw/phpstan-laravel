<?php

declare(strict_types=1);

namespace CalebDW\PhpstanLaravel\ReturnTypes\Methods;

use CalebDW\PhpstanLaravel\Support\CallHelper;
use Illuminate\Support\Enumerable;
use PhpParser\Node\Expr\MethodCall;
use PhpParser\Node\Expr\NullsafeMethodCall;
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

use function in_array;

#[AutowiredService]
final class EnumerableListAllExtension implements DynamicMethodReturnTypeExtension
{
    public function __construct(private CallHelper $callHelper)
    {
    }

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
            (! $methodCall->var instanceof MethodCall && ! $methodCall->var instanceof NullsafeMethodCall)
            || ! $methodCall->var->name instanceof Identifier
            || ! in_array($methodCall->var->name->toLowerString(), ['values', 'keys'], true)
        ) {
            return null;
        }

        $collection = $this->callHelper->frameworkReceiver($methodCall, $scope);

        if ($collection === null || $this->callHelper->frameworkReceiver($methodCall->var, $scope) === null) {
            return null;
        }

        $array = new ArrayType(new IntegerType(), $collection->getIterableValueType());

        return TypeCombinator::intersect($array, new AccessoryArrayListType());
    }
}
