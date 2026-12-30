<?php

declare(strict_types=1);

namespace CalebDW\PhpstanLaravel\ReturnTypes\Methods;

use CalebDW\PhpstanLaravel\Support\CallHelper;
use Illuminate\Database\Eloquent\Builder as EloquentBuilder;
use Illuminate\Database\Eloquent\Collection as EloquentCollection;
use Illuminate\Database\Query\Builder as QueryBuilder;
use Illuminate\Support\Collection;
use Illuminate\Support\Enumerable;
use Illuminate\Support\LazyCollection;
use PhpParser\Node\Expr\MethodCall;
use PhpParser\Node\Expr\StaticCall;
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

use function collect;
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
        $source = $methodCall->var;

        if (
            (! $source instanceof MethodCall && ! $source instanceof StaticCall)
            || ! $source->name instanceof Identifier
            || ! $this->reindexes($source, $scope)
        ) {
            return null;
        }

        $collection = $scope->getType($source);

        if (
            ! $this->isFrameworkMethod($this->callHelper->receiverType($source, $scope), $source->name->toLowerString(), $scope)
            || ! $this->isFrameworkMethod($collection, 'all', $scope)
        ) {
            return null;
        }

        $array = new ArrayType(new IntegerType(), $collection->getIterableValueType());

        return TypeCombinator::intersect($array, new AccessoryArrayListType());
    }

    /** Without a key, pluck() numbers its results from zero, as values() and keys() do. */
    private function reindexes(MethodCall|StaticCall $call, Scope $scope): bool
    {
        if (! $call->name instanceof Identifier || $call->isFirstClassCallable()) {
            return false;
        }

        $name = $call->name->toLowerString();

        if ($name !== 'pluck') {
            return in_array($name, ['values', 'keys'], true);
        }

        if (collect($call->getArgs())->contains(static fn ($a) => $a->unpack)) {
            return false;
        }

        $keyArg = $call->getArg('key', 1);

        return $keyArg === null || $scope->getType($keyArg->value)->isNull()->yes();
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
                    EloquentBuilder::class,
                    QueryBuilder::class,
                ], true)
            ) {
                return false;
            }
        }

        return true;
    }
}
