<?php

declare(strict_types=1);

namespace CalebDW\PhpstanLaravel\ReturnTypes\Methods;

use CalebDW\PhpstanLaravel\Support\CallHelper;
use CalebDW\PhpstanLaravel\Support\TypeHelper;
use CalebDW\PhpstanLaravel\Support\ValidationHelper;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\ValidatedInput;
use PhpParser\Node\Expr\MethodCall;
use PHPStan\Analyser\Scope;
use PHPStan\DependencyInjection\AutowiredService;
use PHPStan\Reflection\MethodReflection;
use PHPStan\Type\DynamicMethodReturnTypeExtension;
use PHPStan\Type\Generic\GenericObjectType;
use PHPStan\Type\Type;
use PHPStan\Type\TypeCombinator;

use function array_map;
use function count;
use function in_array;

#[AutowiredService]
final class FormRequestSafeDynamicMethodReturnTypeExtension implements DynamicMethodReturnTypeExtension
{
    public function __construct(
        private CallHelper $callHelper,
        private ValidationHelper $validationHelper,
        private TypeHelper $typeHelper,
    ) {
    }

    public function getClass(): string
    {
        return FormRequest::class;
    }

    public function isMethodSupported(MethodReflection $methodReflection): bool
    {
        return $methodReflection->getName() === 'safe';
    }

    public function getTypeFromMethodCall(MethodReflection $methodReflection, MethodCall $methodCall, Scope $scope): Type|null
    {
        $receiver = $this->callHelper->frameworkReceiver($methodCall, $scope);

        if ($receiver === null) {
            return $this->callHelper->returnTypePerReceiver($methodCall, $scope);
        }

        $shape = $this->validationHelper->requestShape($receiver);
        $args  = $methodCall->getArgs();

        if (count($args) === 0) {
            return $shape === null ? null : new GenericObjectType(ValidatedInput::class, [$shape]);
        }

        $keyLists = $this->typeHelper->constantStringLists($scope->getType($args[0]->value));

        if ($keyLists === []) {
            return null;
        }

        $types = array_map(fn ($k) => $this->validationHelper->pick($shape, $k), $keyLists);

        return in_array(null, $types, true) ? null : TypeCombinator::union(...$types);
    }
}
