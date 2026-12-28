<?php

declare(strict_types=1);

namespace CalebDW\PhpstanLaravel\ReturnTypes\Methods;

use CalebDW\PhpstanLaravel\Support\ModelHelper;
use PhpParser\Node\Expr\MethodCall;
use PHPStan\Analyser\Scope;
use PHPStan\Reflection\MethodReflection;
use PHPStan\Type\DynamicMethodReturnTypeExtension;
use PHPStan\Type\Type;

/**
 * Resolves qualifyColumn() to the constant 'table.column' of the model, so a
 * qualified column can be read back as the model property it names.
 *
 * A builder and a relation qualify the column with the table of their model.
 */
final class QualifyColumnExtension implements DynamicMethodReturnTypeExtension
{
    public function __construct(
        private ModelHelper $modelHelper,
        /** @var class-string receiver the extension is registered for */
        private string $class,
        /** @var string|null template parameter naming the model; null for the model itself */
        private string|null $templateType = null,
    ) {
    }

    public function getClass(): string
    {
        return $this->class;
    }

    public function isMethodSupported(MethodReflection $methodReflection): bool
    {
        return $methodReflection->getName() === 'qualifyColumn';
    }

    public function getTypeFromMethodCall(MethodReflection $methodReflection, MethodCall $methodCall, Scope $scope): Type|null
    {
        $columnArg = $methodCall->getArg('column', 0);

        if ($columnArg === null) {
            return null;
        }

        $receiver = $scope->getType($methodCall->var);
        $models   = $this->templateType === null
            ? $receiver
            : $receiver->getTemplateType($this->class, $this->templateType);

        return $this->modelHelper->getQualifiedColumnType($models, $scope->getType($columnArg->value));
    }
}
