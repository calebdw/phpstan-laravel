<?php

declare(strict_types=1);

namespace CalebDW\PhpstanLaravel\ReturnTypes\Methods;

use CalebDW\PhpstanLaravel\Support\CallHelper;
use CalebDW\PhpstanLaravel\Support\CollectionHelper;
use CalebDW\PhpstanLaravel\Support\SelectHelper;
use Illuminate\Support\Enumerable;
use PhpParser\Node\Expr\MethodCall;
use PHPStan\Analyser\Scope;
use PHPStan\DependencyInjection\AutowiredService;
use PHPStan\Reflection\MethodReflection;
use PHPStan\Type\ArrayType;
use PHPStan\Type\DynamicMethodReturnTypeExtension;
use PHPStan\Type\ObjectType;
use PHPStan\Type\Type;

#[AutowiredService]
final class EnumerableSelectExtension implements DynamicMethodReturnTypeExtension
{
    public function __construct(
        private CallHelper $callHelper,
        private SelectHelper $selectHelper,
        private CollectionHelper $collectionHelper,
    ) {
    }

    public function getClass(): string
    {
        return Enumerable::class;
    }

    public function isMethodSupported(MethodReflection $methodReflection): bool
    {
        return $methodReflection->getName() === 'select';
    }

    public function getTypeFromMethodCall(MethodReflection $methodReflection, MethodCall $methodCall, Scope $scope): Type|null
    {
        $keysArg = $methodCall->getArg('keys', 0);

        if ($keysArg === null) {
            return null;
        }

        $calledOnType = $this->callHelper->frameworkReceiver($methodCall, $scope);

        if ($calledOnType === null || $calledOnType->getObjectClassNames() === []) {
            return $this->callHelper->returnTypePerReceiver($methodCall, $scope);
        }

        $templateTypeMap = $methodReflection->getDeclaringClass()->getActiveTemplateTypeMap();
        $keyType         = $templateTypeMap->getType('TKey');
        $valueType       = $templateTypeMap->getType('TValue');

        if ($keyType === null || $valueType === null) {
            return null;
        }

        $selectedType = $this->selectHelper->selectKeys(
            $valueType,
            $this->keysType($scope->getType($keysArg->value)),
            $scope,
        );

        if ($selectedType === null) {
            return null;
        }

        return $this->collectionHelper->of($calledOnType, $keyType, $selectedType);
    }

    /** select() takes the keys out of an Enumerable, but leaves anything else alone. */
    private function keysType(Type $keysType): Type
    {
        if (! (new ObjectType(Enumerable::class))->isSuperTypeOf($keysType)->yes()) {
            return $keysType;
        }

        return new ArrayType($keysType->getIterableKeyType(), $keysType->getIterableValueType());
    }
}
