<?php

declare(strict_types=1);

namespace CalebDW\PhpstanLaravel\ReturnTypes\Functions;

use CalebDW\PhpstanLaravel\Support\AuthHelper;
use CalebDW\PhpstanLaravel\Support\ContainerHelper;
use Illuminate\Contracts\Auth\Factory;
use PhpParser\Node\Expr\FuncCall;
use PHPStan\Analyser\Scope;
use PHPStan\DependencyInjection\AutowiredService;
use PHPStan\Reflection\FunctionReflection;
use PHPStan\Type\DynamicFunctionReturnTypeExtension;
use PHPStan\Type\Type;
use PHPStan\Type\TypeCombinator;

#[AutowiredService]
final class AuthExtension implements DynamicFunctionReturnTypeExtension
{
    public function __construct(private AuthHelper $authHelper, private ContainerHelper $containerHelper)
    {
    }

    public function isFunctionSupported(FunctionReflection $functionReflection): bool
    {
        return $functionReflection->getName() === 'auth';
    }

    public function getTypeFromFunctionCall(FunctionReflection $functionReflection, FuncCall $functionCall, Scope $scope): Type
    {
        $arg = $functionCall->getArg('guard', 0);

        if ($arg === null) {
            return $this->containerHelper->getType(Factory::class);
        }

        $type = $scope->getType($arg->value);

        if ($type->isNull()->yes()) {
            return $this->containerHelper->getType(Factory::class);
        }

        $guardType = $this->authHelper->getGuardTypeFromType(TypeCombinator::removeNull($type));

        return $type->isNull()->no()
            ? $guardType
            : TypeCombinator::union($guardType, $this->containerHelper->getType(Factory::class));
    }
}
