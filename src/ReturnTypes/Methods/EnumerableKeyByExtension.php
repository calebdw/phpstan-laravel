<?php

declare(strict_types=1);

namespace CalebDW\PhpstanLaravel\ReturnTypes\Methods;

use CalebDW\PhpstanLaravel\Support\CallHelper;
use CalebDW\PhpstanLaravel\Support\CollectionHelper;
use CalebDW\PhpstanLaravel\Support\ColumnHelper;
use Illuminate\Support\Enumerable;
use PhpParser\Node\Expr\MethodCall;
use PHPStan\Analyser\Scope;
use PHPStan\DependencyInjection\AutowiredService;
use PHPStan\Reflection\MethodReflection;
use PHPStan\Type\DynamicMethodReturnTypeExtension;
use PHPStan\Type\Type;

#[AutowiredService]
final class EnumerableKeyByExtension implements DynamicMethodReturnTypeExtension
{
    public function __construct(
        private CallHelper $callHelper,
        private ColumnHelper $columnHelper,
        private CollectionHelper $collectionHelper,
    ) {
    }

    public function getClass(): string
    {
        return Enumerable::class;
    }

    public function isMethodSupported(MethodReflection $methodReflection): bool
    {
        return $methodReflection->getName() === 'keyBy';
    }

    public function getTypeFromMethodCall(MethodReflection $methodReflection, MethodCall $methodCall, Scope $scope): Type|null
    {
        $keyArg = $methodCall->getArg('keyBy', 0);

        if ($keyArg === null) {
            return null;
        }

        $calledOnType = $this->callHelper->frameworkReceiver($methodCall, $scope);

        if ($calledOnType === null || $calledOnType->getObjectClassNames() === []) {
            return $this->callHelper->returnTypePerReceiver($methodCall, $scope);
        }

        // Unlike pluck, keyBy only rewrites the keys, so the value type and
        // the collection class both carry over unchanged.
        $valueType = $calledOnType->getTemplateType(Enumerable::class, 'TValue');

        return $this->collectionHelper->of(
            $calledOnType,
            $this->columnHelper->normalizeKey(
                $this->columnHelper->getKeyType($valueType, $keyArg, $scope),
            ),
            $valueType,
        );
    }
}
