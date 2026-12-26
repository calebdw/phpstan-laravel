<?php

declare(strict_types=1);

namespace CalebDW\PhpstanLaravel\ReturnTypes\Methods;

use CalebDW\PhpstanLaravel\Support\ColumnHelper;
use PhpParser\Node\Expr\MethodCall;
use PHPStan\Analyser\Scope;
use PHPStan\Reflection\MethodReflection;
use PHPStan\Type\DynamicMethodReturnTypeExtension;
use PHPStan\Type\Type;
use PHPStan\Type\TypeCombinator;

use function in_array;

/**
 * Resolves value(), soleValue() and valueOrFail() against the model behind an
 * Eloquent builder or relation.
 *
 * A relation forwards these calls to its underlying builder, so the two read
 * the same column off the same model.
 */
final class EloquentValueExtension implements DynamicMethodReturnTypeExtension
{
    public function __construct(
        private ColumnHelper $columnHelper,
        /** @var class-string receiver the extension is registered for */
        private string $class,
        /** @var string template parameter naming the model */
        private string $templateType,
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

        $modelType = $scope->getType($methodCall->var)->getTemplateType($this->class, $this->templateType);
        $type      = $this->columnHelper->getTypeFromArg($modelType, $columnArg, $scope);

        if ($type === null) {
            return null;
        }

        // value() returns null when no row matches; the other methods throw instead.
        return $methodReflection->getName() === 'value' ? TypeCombinator::addNull($type) : $type;
    }
}
