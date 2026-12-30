<?php

declare(strict_types=1);

namespace CalebDW\PhpstanLaravel\ReturnTypes\Methods;

use CalebDW\PhpstanLaravel\Support\CallHelper;
use CalebDW\PhpstanLaravel\Types\ModelFactoryType;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Database\Eloquent\Model;
use PhpParser\Node\Expr\MethodCall;
use PHPStan\Analyser\Scope;
use PHPStan\DependencyInjection\AutowiredService;
use PHPStan\Reflection\MethodReflection;
use PHPStan\TrinaryLogic;
use PHPStan\Type\DynamicMethodReturnTypeExtension;
use PHPStan\Type\ErrorType;
use PHPStan\Type\ObjectType;
use PHPStan\Type\Type;
use PHPStan\Type\TypeCombinator;
use PHPStan\Type\TypeUtils;

use function in_array;

#[AutowiredService]
final class FactoryDynamicMethodReturnTypeExtension implements DynamicMethodReturnTypeExtension
{
    public function __construct(private CallHelper $callHelper)
    {
    }

    public function getClass(): string
    {
        return Factory::class;
    }

    public function isMethodSupported(MethodReflection $methodReflection): bool
    {
        return true;
    }

    public function getTypeFromMethodCall(MethodReflection $methodReflection, MethodCall $methodCall, Scope $scope): Type|null
    {
        $types = [];

        foreach (TypeUtils::flattenTypes($this->callHelper->receiverType($methodCall, $scope)) as $factory) {
            $type = $factory instanceof ModelFactoryType
                ? $this->factoryType($factory, $methodReflection->getName(), $methodCall, $scope)
                : null;

            if ($type === null) {
                return null;
            }

            $types[] = $type;
        }

        return TypeCombinator::union(...$types);
    }

    private function factoryType(ModelFactoryType $factory, string $name, MethodCall $methodCall, Scope $scope): Type|null
    {
        if (in_array($name, ['count', 'times'], true)) {
            if ($methodCall->getArgs() === []) {
                return new ErrorType();
            }

            $argType = $scope->getType($methodCall->getArgs()[0]->value);

            if ($argType->isInteger()->yes()) {
                return new ModelFactoryType($factory->getClassName(), null, null, TrinaryLogic::createNo());
            }

            if ($argType->isNull()->yes()) {
                return new ModelFactoryType($factory->getClassName(), null, null, TrinaryLogic::createYes());
            }

            return new ModelFactoryType($factory->getClassName(), null, null, TrinaryLogic::createMaybe());
        }

        $returnType = $this->callHelper->returnType($factory->getMethod($name, $scope), $methodCall, $scope);

        if (in_array($name, ['create', 'createQuietly', 'make'], true)) {
            if ($factory->isSingleModel()->yes()) {
                return TypeCombinator::remove($returnType, new ObjectType(Collection::class));
            }

            if ($factory->isSingleModel()->no()) {
                return TypeCombinator::remove($returnType, new ObjectType(Model::class));
            }
        }

        if (! $returnType->isSuperTypeOf($factory)->yes()) {
            return null;
        }

        return $factory;
    }
}
