<?php

declare(strict_types=1);

namespace CalebDW\PhpstanLaravel\ReturnTypes\Methods;

use CalebDW\PhpstanLaravel\Reflection\EloquentBuilderMethodReflection;
use CalebDW\PhpstanLaravel\Support\BuilderHelper;
use CalebDW\PhpstanLaravel\Support\CallHelper;
use CalebDW\PhpstanLaravel\Support\ModelPropertyHelper;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Query\Builder as QueryBuilder;
use PhpParser\Node\Expr\MethodCall;
use PHPStan\Analyser\Scope;
use PHPStan\PhpDoc\TypeStringResolver;
use PHPStan\Reflection\MethodReflection;
use PHPStan\Reflection\ParametersAcceptorSelector;
use PHPStan\Type\DynamicMethodReturnTypeExtension;
use PHPStan\Type\MixedType;
use PHPStan\Type\Type;
use PHPStan\Type\TypeCombinator;
use PHPStan\Type\TypeUtils;

use function array_map;
use function count;
use function in_array;
use function strtolower;

/**
 * Resolves query aggregates against the model behind a builder or relation.
 *
 * Unlike value() and pluck(), these return what the database sends back. No
 * model is hydrated, so casts and accessors do not run.
 */
final class ModelAggregateExtension implements DynamicMethodReturnTypeExtension
{
    /** @param class-string $class */
    public function __construct(
        private CallHelper $callHelper,
        private ModelPropertyHelper $modelPropertyHelper,
        private BuilderHelper $builderHelper,
        private TypeStringResolver $stringResolver,
        private string $class,
    ) {
    }

    public function getClass(): string
    {
        return $this->class;
    }

    public function isMethodSupported(MethodReflection $methodReflection): bool
    {
        return in_array($methodReflection->getName(), ['max', 'min', 'aggregate'], true);
    }

    public function getTypeFromMethodCall(MethodReflection $methodReflection, MethodCall $methodCall, Scope $scope): Type|null
    {
        $arguments = $this->arguments($methodReflection->getName(), $methodCall, $scope);

        if ($arguments === null) {
            return null;
        }

        [$functions, $columns] = $arguments;
        $types                 = [];
        $supported             = false;

        foreach (TypeUtils::flattenTypes($this->callHelper->receiverType($methodCall, $scope)) as $receiver) {
            if (! $receiver->hasMethod($methodReflection->getName())->yes()) {
                return null;
            }

            $method = $receiver->getMethod($methodReflection->getName(), $scope);
            $type   = ParametersAcceptorSelector::selectFromArgs(
                $scope,
                $methodCall->getArgs(),
                $method->getVariants(),
                $method->getNamedArgumentsVariants(),
            )->getReturnType();

            if ($type instanceof MixedType && $this->isQueryAggregate($method)) {
                $aggregate = $this->aggregateType($receiver, $functions, $columns);

                if ($aggregate !== null) {
                    $type      = $aggregate;
                    $supported = true;
                }
            }

            $types[] = $type;
        }

        return $supported ? TypeCombinator::union(...$types) : null;
    }

    private function isQueryAggregate(MethodReflection $method): bool
    {
        $class = $method->getDeclaringClass();

        if (! $method->getPrototype() instanceof EloquentBuilderMethodReflection || ! $class->is(Builder::class) || $class->hasNativeMethod($method->getName())) {
            return false;
        }

        $queries = $this->builderHelper->queryBuilderType($class)->getObjectClassReflections();

        foreach ($queries as $query) {
            if (! $query->hasNativeMethod($method->getName()) || $query->getNativeMethod($method->getName())->getDeclaringClass()->getName() !== QueryBuilder::class) {
                return false;
            }
        }

        return $queries !== [];
    }

    /** @return array{list<string>, list<string>}|null */
    private function arguments(string $method, MethodCall $call, Scope $scope): array|null
    {
        if ($method !== 'aggregate') {
            $column  = $call->getArg('column', 0);
            $columns = $column === null ? null : $this->constantStrings($scope->getType($column->value));

            return $columns === null ? null : [[$method], $columns];
        }

        $function  = $call->getArg('function', 0);
        $functions = $function === null ? null : $this->constantStrings($scope->getType($function->value));

        if ($functions === null) {
            return null;
        }

        $argument = $call->getArg('columns', 1);

        if ($argument === null) {
            return [$functions, ['*']];
        }

        $type = $scope->getType($argument->value);

        if (! $type->isConstantArray()->yes()) {
            return null;
        }

        $columns = [];

        foreach ($type->getConstantArrays() as $array) {
            if (count($array->getValueTypes()) !== 1 || $array->getOptionalKeys() !== []) {
                return null;
            }

            foreach ($array->getValueTypes() as $value) {
                $strings = $this->constantStrings($value);

                if ($strings === null) {
                    return null;
                }

                $columns = [...$columns, ...$strings];
            }
        }

        return $columns === [] ? null : [$functions, $columns];
    }

    /** @return list<string>|null */
    private function constantStrings(Type $type): array|null
    {
        if (! $type->isString()->yes() || ! $type->isConstantScalarValue()->yes()) {
            return null;
        }

        $strings = $type->getConstantStrings();

        return $strings === [] ? null : array_map(static fn ($s) => $s->getValue(), $strings);
    }

    /**
     * @param list<string> $functions
     * @param list<string> $columns
     */
    private function aggregateType(Type $receiver, array $functions, array $columns): Type|null
    {
        $types = [];

        foreach ($functions as $function) {
            $function = strtolower($function);

            if ($function === 'count') {
                $types[] = $this->stringResolver->resolve('int<0, max>|numeric-string|null');

                continue;
            }

            if (! in_array($function, ['min', 'max', 'sum', 'avg'], true)) {
                return null;
            }

            $models = $this->builderHelper->getModelType($receiver)?->getObjectClassReflections() ?? [];

            if ($models === []) {
                return null;
            }

            foreach ($models as $model) {
                foreach ($columns as $column) {
                    $type = $this->modelPropertyHelper->getAggregateType($model, $column);

                    if ($type === null) {
                        return null;
                    }

                    if (in_array($function, ['sum', 'avg'], true)) {
                        $numeric = $this->stringResolver->resolve('float|int|numeric-string');

                        if (! $numeric->isSuperTypeOf($type)->yes()) {
                            return null;
                        }

                        $type = $numeric;
                    }

                    $types[] = TypeCombinator::addNull($type);
                }
            }
        }

        return $types === [] ? null : TypeCombinator::union(...$types);
    }
}
