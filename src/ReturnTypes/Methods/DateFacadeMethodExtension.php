<?php

declare(strict_types=1);

namespace CalebDW\PhpstanLaravel\ReturnTypes\Methods;

use Illuminate\Support\Carbon as IlluminateCarbon;
use PhpParser\Node\Expr\MethodCall;
use PHPStan\Analyser\Scope;
use PHPStan\Reflection\MethodReflection;
use PHPStan\Reflection\ParametersAcceptorSelector;
use PHPStan\Type\DynamicMethodReturnTypeExtension;
use PHPStan\Type\ObjectType;
use PHPStan\Type\Type;
use PHPStan\Type\TypeTraverser;

use function in_array;
use function now;

/**
 * Laravel declares these methods as returning `Illuminate\Support\Carbon`, but they build the date through the
 * `Date` facade, so they return the class the application passed to `Date::use()`.
 */
final class DateFacadeMethodExtension implements DynamicMethodReturnTypeExtension
{
    private const array METHODS = ['asDateTime', 'date', 'freshTimestamp', 'nextRunDate', 'toDate'];

    /** @param class-string $class */
    public function __construct(
        private string $class,
    ) {
    }

    public function getClass(): string
    {
        return $this->class;
    }

    public function isMethodSupported(MethodReflection $methodReflection): bool
    {
        return in_array($methodReflection->getName(), self::METHODS, strict: true)
            && $methodReflection->getDeclaringClass()->getName() === $this->class;
    }

    public function getTypeFromMethodCall(MethodReflection $methodReflection, MethodCall $methodCall, Scope $scope): Type|null
    {
        $dateClass = now()::class;

        if ($dateClass === IlluminateCarbon::class) {
            return null;
        }

        $returnType = ParametersAcceptorSelector::selectFromArgs(
            $scope,
            $methodCall->getArgs(),
            $methodReflection->getVariants(),
        )->getReturnType();

        return TypeTraverser::map($returnType, static function (Type $type, callable $traverse) use ($dateClass): Type {
            if ($type->isObject()->yes() && $type->getObjectClassNames() === [IlluminateCarbon::class]) {
                return new ObjectType($dateClass);
            }

            return $traverse($type);
        });
    }
}
