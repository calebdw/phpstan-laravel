<?php

declare(strict_types=1);

namespace CalebDW\PhpstanLaravel\ReturnTypes\Methods;

use CalebDW\PhpstanLaravel\Support\BuilderHelper;
use CalebDW\PhpstanLaravel\Support\CallHelper;
use CalebDW\PhpstanLaravel\Support\ModelPropertyHelper;
use PhpParser\Node\Expr\MethodCall;
use PHPStan\Analyser\Scope;
use PHPStan\Reflection\MethodReflection;
use PHPStan\Reflection\ParametersAcceptorSelector;
use PHPStan\Type\DynamicMethodReturnTypeExtension;
use PHPStan\Type\Type;
use PHPStan\Type\TypeCombinator;
use PHPStan\Type\TypeUtils;

use function in_array;

/**
 * Resolves value(), soleValue() and valueOrFail() against the model behind an
 * Eloquent builder or relation.
 *
 * A relation forwards these calls to its underlying builder, so the two read
 * the same column off the same model.
 */
final class ModelValueExtension implements DynamicMethodReturnTypeExtension
{
    /** @param class-string $class */
    public function __construct(
        private CallHelper $callHelper,
        private ModelPropertyHelper $modelPropertyHelper,
        private BuilderHelper $builderHelper,
        private string $class,
    ) {
    }

    public function getClass(): string
    {
        return $this->class;
    }

    public function isMethodSupported(MethodReflection $methodReflection): bool
    {
        return in_array($methodReflection->getName(), ['soleValue', 'value', 'valueOrFail'], true);
    }

    public function getTypeFromMethodCall(MethodReflection $methodReflection, MethodCall $methodCall, Scope $scope): Type|null
    {
        $columnArg = $methodCall->getArg('column', 0);

        if ($columnArg === null) {
            return null;
        }

        $types     = [];
        $supported = false;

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

            if ($this->builderHelper->isNativeBuilderMethod($method)) {
                $modelType = $this->builderHelper->getModelType($receiver);
                $column    = $modelType === null ? null : $this->modelPropertyHelper->getReadableColumnType($modelType, $scope->getType($columnArg->value), $scope);

                if ($column !== null) {
                    $type      = $method->getName() === 'value' ? TypeCombinator::addNull($column) : $column;
                    $supported = true;
                }
            }

            $types[] = $type;
        }

        return $supported ? TypeCombinator::union(...$types) : null;
    }
}
