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
        return $methodReflection->getName() === 'qualifyColumn';
    }

    public function getTypeFromMethodCall(MethodReflection $methodReflection, MethodCall $methodCall, Scope $scope): Type|null
    {
        $columnArg = $methodCall->getArg('column', 0);

        if ($columnArg === null || $this->hasTableMutation($methodCall->var)) {
            return null;
        }

        $types = [];

        foreach (TypeUtils::flattenTypes($scope->getType($methodCall->var)) as $receiver) {
            if (! $receiver->hasMethod('qualifyColumn')->yes()) {
                return null;
            }

            $method = $receiver->getMethod('qualifyColumn', $scope);
            $type   = $this->callHelper->returnType($method, $methodCall, $scope);

            if ($method->getDeclaringClass()->getName() === Model::class || $this->builderHelper->isNativeBuilderMethod($method)) {
                $models = $this->templateType === null
                    ? $receiver
                    : $receiver->getTemplateType($this->class, $this->templateType);
                $type   = $this->modelHelper->getQualifiedColumnType($models, $scope->getType($columnArg->value)) ?? $type;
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
