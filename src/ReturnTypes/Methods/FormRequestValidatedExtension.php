<?php

declare(strict_types=1);

namespace CalebDW\PhpstanLaravel\ReturnTypes\Methods;

use CalebDW\PhpstanLaravel\Support\CallHelper;
use CalebDW\PhpstanLaravel\Support\ColumnHelper;
use CalebDW\PhpstanLaravel\Support\ValidationHelper;
use Illuminate\Foundation\Http\FormRequest;
use PhpParser\Node\Expr\MethodCall;
use PHPStan\Analyser\Scope;
use PHPStan\DependencyInjection\AutowiredService;
use PHPStan\Reflection\MethodReflection;
use PHPStan\Type\DynamicMethodReturnTypeExtension;
use PHPStan\Type\Type;

#[AutowiredService]
final class FormRequestValidatedExtension implements DynamicMethodReturnTypeExtension
{
    public function __construct(
        private CallHelper $callHelper,
        private ValidationHelper $validationHelper,
        private ColumnHelper $columnHelper,
    ) {
    }

    public function getClass(): string
    {
        return FormRequest::class;
    }

    public function isMethodSupported(MethodReflection $methodReflection): bool
    {
        return $methodReflection->getName() === 'validated';
    }

    public function getTypeFromMethodCall(MethodReflection $methodReflection, MethodCall $methodCall, Scope $scope): Type|null
    {
        $calledOn = $this->callHelper->frameworkReceiver($methodCall, $scope);

        if ($calledOn === null) {
            return $this->callHelper->returnTypePerReceiver($methodCall, $scope);
        }

        $shape = $this->validationHelper->requestShape($calledOn);

        if ($shape === null) {
            return null;
        }

        $keyArg = $methodCall->getArg('key', 0);

        if ($keyArg === null) {
            return $shape;
        }

        // validated($key, $default) is data_get() on the validated array.
        return $this->columnHelper->dataGet(
            $shape,
            $scope->getType($keyArg->value),
            $methodCall->getArg('default', 1),
            $scope,
        );
    }
}
