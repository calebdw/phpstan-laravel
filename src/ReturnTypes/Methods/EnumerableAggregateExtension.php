<?php

declare(strict_types=1);

namespace CalebDW\PhpstanLaravel\ReturnTypes\Methods;

use CalebDW\PhpstanLaravel\Support\CallHelper;
use CalebDW\PhpstanLaravel\Support\ColumnHelper;
use Illuminate\Support\Enumerable;
use PhpParser\Node\Expr\MethodCall;
use PHPStan\Analyser\Scope;
use PHPStan\DependencyInjection\AutowiredService;
use PHPStan\Reflection\MethodReflection;
use PHPStan\Type\Accessory\AccessoryArrayListType;
use PHPStan\Type\ArrayType;
use PHPStan\Type\DynamicMethodReturnTypeExtension;
use PHPStan\Type\FloatType;
use PHPStan\Type\IntegerType;
use PHPStan\Type\StringType;
use PHPStan\Type\Type;
use PHPStan\Type\TypeCombinator;

use function in_array;

#[AutowiredService]
final class EnumerableAggregateExtension implements DynamicMethodReturnTypeExtension
{
    private const array METHODS = ['sum', 'min', 'max', 'avg', 'average', 'median', 'mode'];

    public function __construct(private CallHelper $callHelper, private ColumnHelper $columnHelper)
    {
    }

    public function getClass(): string
    {
        return Enumerable::class;
    }

    public function isMethodSupported(MethodReflection $methodReflection): bool
    {
        return in_array($methodReflection->getName(), self::METHODS, true);
    }

    public function getTypeFromMethodCall(MethodReflection $methodReflection, MethodCall $methodCall, Scope $scope): Type|null
    {
        $receiver = $this->callHelper->frameworkReceiver($methodCall, $scope);

        if ($receiver === null) {
            return $this->callHelper->returnTypePerReceiver($methodCall, $scope);
        }

        $callbackArg = $methodCall->getArg('callback', 0)
            ?? $methodCall->getArg('key', 0);
        $from        = $receiver->getTemplateType(Enumerable::class, 'TValue');
        $type        = $callbackArg === null
            ? $from
            : $this->columnHelper->getTypeFromArg($from, $callbackArg, $scope);

        if ($type === null) {
            return null;
        }

        return match ($methodReflection->getName()) {
            // min/max skip an empty collection (and null items). sum() starts from 0.
            'sum' => $this->sumType($type),
            'min', 'max' => $callbackArg === null ? null : TypeCombinator::addNull($type),
            'avg', 'average' => $this->averageType($type),
            'median' => $this->medianType($type),
            'mode' => $this->modeType($type),
            default => null,
        };
    }

    /**
     * sum() reduces with `+` starting from int 0, so an empty collection is
     * always int, null items count as zero, and numeric strings (decimal
     * columns) widen to int|float. That holds per union member, so a mix such
     * as int|numeric-string (an aggregate alias that one driver returns as an
     * int and another as a decimal string) widens the same way.
     */
    private function sumType(Type $type): Type|null
    {
        $type = TypeCombinator::removeNull($type);

        if ($type->isInteger()->yes()) {
            return new IntegerType();
        }

        $summable = TypeCombinator::union(new IntegerType(), new FloatType(), new StringType());

        if ($summable->isSuperTypeOf($type)->yes()) {
            return TypeCombinator::union(new IntegerType(), new FloatType());
        }

        return null;
    }

    /**
     * avg() is `$sum / $count`. PHP int division stays int when it divides
     * evenly, otherwise float. Empty (or all-null) collections return null.
     */
    private function averageType(Type $type): Type
    {
        $result = $type->isInteger()->no() && $type->isFloat()->yes()
            ? new FloatType()
            : TypeCombinator::union(new IntegerType(), new FloatType());

        return TypeCombinator::addNull($result);
    }

    /**
     * Odd count returns the middle item. Even count averages the two middles
     * (which may be float). Empty returns null.
     */
    private function medianType(Type $type): Type
    {
        $result = $type->isInteger()->no() && $type->isFloat()->yes()
            ? $type
            : TypeCombinator::union($type, new FloatType());

        return TypeCombinator::addNull($result);
    }

    /**
     * mode() counts values then returns `keys()->all()` of the highest
     * counts, i.e. the values themselves, or null if empty.
     */
    private function modeType(Type $type): Type
    {
        return TypeCombinator::addNull(TypeCombinator::intersect(
            new ArrayType(new IntegerType(), $type),
            new AccessoryArrayListType(),
        ));
    }
}
