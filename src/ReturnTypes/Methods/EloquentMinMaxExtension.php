<?php

declare(strict_types=1);

namespace CalebDW\PhpstanLaravel\ReturnTypes\Methods;

use CalebDW\PhpstanLaravel\Support\ModelPropertyHelper;
use PhpParser\Node\Expr\MethodCall;
use PHPStan\Analyser\Scope;
use PHPStan\Reflection\MethodReflection;
use PHPStan\Type\DynamicMethodReturnTypeExtension;
use PHPStan\Type\MixedType;
use PHPStan\Type\Type;
use PHPStan\Type\TypeCombinator;

use function in_array;

/**
 * Resolves min() and max() against the model behind an Eloquent builder or
 * relation.
 *
 * Unlike value() and pluck(), these return what the database sends back. No
 * model is hydrated, so casts and accessors do not run.
 */
final class EloquentMinMaxExtension implements DynamicMethodReturnTypeExtension
{
    public function __construct(
        private ModelPropertyHelper $modelPropertyHelper,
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
        return in_array($methodReflection->getName(), ['max', 'min'], true);
    }

    public function getTypeFromMethodCall(MethodReflection $methodReflection, MethodCall $methodCall, Scope $scope): Type|null
    {
        $columnArg = $methodCall->getArg('column', 0);

        // A custom builder or a scope can declare its own min() or max().
        if (
            $columnArg === null
            || ! $methodReflection->getVariants()[0]->getReturnType() instanceof MixedType
            || $methodReflection->getDeclaringClass()->hasNativeMethod($methodReflection->getName())
        ) {
            return null;
        }

        $columns = $scope->getType($columnArg->value)->getConstantStrings();
        $models  = $scope->getType($methodCall->var)->getTemplateType($this->class, $this->templateType)->getObjectClassReflections();
        $types   = [];

        foreach ($models as $model) {
            foreach ($columns as $column) {
                $type = $this->modelPropertyHelper->getAggregateType($model, $column->getValue());

                if ($type === null) {
                    return null;
                }

                $types[] = $type;
            }
        }

        // The aggregate is null when no row matches.
        return $types === [] ? null : TypeCombinator::addNull(TypeCombinator::union(...$types));
    }
}
