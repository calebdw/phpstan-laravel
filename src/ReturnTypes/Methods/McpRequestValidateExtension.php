<?php

declare(strict_types=1);

namespace CalebDW\PhpstanLaravel\ReturnTypes\Methods;

use CalebDW\PhpstanLaravel\Support\ValidationHelper;
use Laravel\Mcp\Request;
use PhpParser\Node\Expr\MethodCall;
use PHPStan\Analyser\Scope;
use PHPStan\DependencyInjection\AutowiredService;
use PHPStan\Reflection\MethodReflection;
use PHPStan\Type\DynamicMethodReturnTypeExtension;
use PHPStan\Type\Type;

#[AutowiredService]
final class McpRequestValidateExtension implements DynamicMethodReturnTypeExtension
{
    public function __construct(private ValidationHelper $validationHelper)
    {
    }

    public function getClass(): string
    {
        return Request::class;
    }

    public function isMethodSupported(MethodReflection $methodReflection): bool
    {
        return $methodReflection->getName() === 'validate'
            && $methodReflection->getDeclaringClass()->getName() === Request::class;
    }

    public function getTypeFromMethodCall(MethodReflection $methodReflection, MethodCall $methodCall, Scope $scope): Type|null
    {
        return $this->validationHelper->shapeFromRulesArg($methodCall, $scope, 'rules', 0);
    }
}
