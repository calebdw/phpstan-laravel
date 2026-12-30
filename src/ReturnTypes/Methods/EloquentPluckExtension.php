<?php

declare(strict_types=1);

namespace CalebDW\PhpstanLaravel\ReturnTypes\Methods;

use CalebDW\PhpstanLaravel\Support\BuilderHelper;
use CalebDW\PhpstanLaravel\Support\CallHelper;
use CalebDW\PhpstanLaravel\Support\ModelPropertyHelper;
use Illuminate\Support\Collection;
use PhpParser\Node\Expr\MethodCall;
use PHPStan\Analyser\Scope;
use PHPStan\Reflection\MethodReflection;
use PHPStan\Type\DynamicMethodReturnTypeExtension;
use PHPStan\Type\Generic\GenericObjectType;
use PHPStan\Type\IntegerType;
use PHPStan\Type\MixedType;
use PHPStan\Type\Type;
use PHPStan\Type\TypeCombinator;
use PHPStan\Type\TypeUtils;

/**
 * Resolves pluck() against the model behind an Eloquent builder or relation.
 *
 * A relation forwards unknown calls to its underlying builder, so the two read
 * the same column off the same model. They differ only in which template
 * parameter names that model.
 */
final class EloquentPluckExtension implements DynamicMethodReturnTypeExtension
{
    public function __construct(
        private ModelPropertyHelper $modelPropertyHelper,
        private BuilderHelper $builderHelper,
        private CallHelper $callHelper,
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
        return $methodReflection->getName() === 'pluck';
    }

    public function getTypeFromMethodCall(MethodReflection $methodReflection, MethodCall $methodCall, Scope $scope): Type|null
    {
        $valueArg = $methodCall->getArg('column', 0);
        $keyArg   = $methodCall->getArg('key', 1);

        if ($valueArg === null) {
            return null;
        }

        $types     = [];
        $supported = false;

        foreach (TypeUtils::flattenTypes(TypeCombinator::removeNull($scope->getType($methodCall->var))) as $receiver) {
            if (! $receiver->hasMethod('pluck')->yes()) {
                return null;
            }

            $method = $receiver->getMethod('pluck', $scope);
            $type   = $this->callHelper->returnType($method, $methodCall, $scope);

            if ($this->builderHelper->isNativeBuilderMethod($method)) {
                $from      = $receiver->getTemplateType($this->class, $this->templateType);
                $value     = $this->modelPropertyHelper->getReadableColumnType($from, $scope->getType($valueArg->value), $scope);
                $key       = $keyArg === null
                    ? new IntegerType()
                    : $this->modelPropertyHelper->getColumnKeyType($from, $scope->getType($keyArg->value));
                $type      = new GenericObjectType(Collection::class, [$key, $value ?? new MixedType()]);
                $supported = true;
            }

            $types[] = $type;
        }

        return $supported ? TypeCombinator::union(...$types) : null;
    }
}
