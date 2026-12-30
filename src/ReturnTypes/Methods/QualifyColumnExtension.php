<?php

declare(strict_types=1);

namespace CalebDW\PhpstanLaravel\ReturnTypes\Methods;

use CalebDW\PhpstanLaravel\Support\BuilderHelper;
use CalebDW\PhpstanLaravel\Support\CallHelper;
use CalebDW\PhpstanLaravel\Support\ModelHelper;
use Illuminate\Database\Eloquent\Model;
use PhpParser\Node\Expr;
use PhpParser\Node\Expr\MethodCall;
use PhpParser\Node\Expr\StaticCall;
use PhpParser\Node\Identifier;
use PHPStan\Analyser\Scope;
use PHPStan\Reflection\MethodReflection;
use PHPStan\Type\DynamicMethodReturnTypeExtension;
use PHPStan\Type\Type;
use PHPStan\Type\TypeCombinator;
use PHPStan\Type\TypeUtils;

use function in_array;

final class QualifyColumnExtension implements DynamicMethodReturnTypeExtension
{
    public function __construct(
        private ModelHelper $modelHelper,
        private BuilderHelper $builderHelper,
        private CallHelper $callHelper,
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
        return in_array($methodReflection->getName(), ['qualifyColumn', 'qualifyColumns'], true);
    }

    public function getTypeFromMethodCall(MethodReflection $methodReflection, MethodCall $methodCall, Scope $scope): Type|null
    {
        $name      = $methodReflection->getName();
        $columnArg = $methodCall->getArg($name === 'qualifyColumns' ? 'columns' : 'column', 0);

        if ($columnArg === null || $this->hasTableMutation($methodCall->var)) {
            return null;
        }

        $types = [];

        foreach (TypeUtils::flattenTypes(TypeCombinator::removeNull($scope->getType($methodCall->var))) as $receiver) {
            if (! $receiver->hasMethod($name)->yes()) {
                return null;
            }

            $method = $receiver->getMethod($name, $scope);
            $type   = $this->callHelper->returnType($method, $methodCall, $scope);

            $native = $method->getDeclaringClass()->getName() === Model::class || $this->builderHelper->isNativeBuilderMethod($method);

            if ($native && $name === 'qualifyColumns') {
                $qualifier = $receiver->getMethod('qualifyColumn', $scope);
                $native    = $qualifier->getDeclaringClass()->getName() === Model::class || $this->builderHelper->isNativeBuilderMethod($qualifier);
            }

            if ($native) {
                $models = $this->templateType === null
                    ? $receiver
                    : $receiver->getTemplateType($this->class, $this->templateType);
                $column = $scope->getType($columnArg->value);
                $type   = ($name === 'qualifyColumns'
                    ? $this->modelHelper->getQualifiedColumnsType($models, $column)
                    : $this->modelHelper->getQualifiedColumnType($models, $column)) ?? $type;
            }

            $types[] = $type;
        }

        return $types === [] ? null : TypeCombinator::union(...$types);
    }

    private function hasTableMutation(Expr $receiver): bool
    {
        while ($receiver instanceof MethodCall || $receiver instanceof StaticCall) {
            if (
                ! $receiver->name instanceof Identifier
                || in_array($receiver->name->toLowerString(), ['from', 'fromraw', 'fromsub', 'setquery', 'setmodel', 'settable'], true)
            ) {
                return true;
            }

            if ($receiver instanceof StaticCall) {
                break;
            }

            $receiver = $receiver->var;
        }

        return false;
    }
}
