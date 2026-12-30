<?php

declare(strict_types=1);

namespace CalebDW\PhpstanLaravel\ReturnTypes\Methods;

use CalebDW\PhpstanLaravel\Support\CallHelper;
use CalebDW\PhpstanLaravel\Support\ModelHelper;
use Illuminate\Database\Eloquent\Model;
use PhpParser\Node\Expr\MethodCall;
use PHPStan\Analyser\Scope;
use PHPStan\DependencyInjection\AutowiredService;
use PHPStan\Reflection\MethodReflection;
use PHPStan\Reflection\ParametersAcceptorSelector;
use PHPStan\Type\DynamicMethodReturnTypeExtension;
use PHPStan\Type\Type;
use PHPStan\Type\TypeCombinator;
use PHPStan\Type\TypeUtils;

use function in_array;

#[AutowiredService]
final class ModelGetKeyExtension implements DynamicMethodReturnTypeExtension
{
    public function __construct(private CallHelper $callHelper, private ModelHelper $modelHelper)
    {
    }

    public function getClass(): string
    {
        return Model::class;
    }

    public function isMethodSupported(MethodReflection $methodReflection): bool
    {
        return in_array($methodReflection->getName(), ['getKey', 'getRouteKey'], true);
    }

    public function getTypeFromMethodCall(MethodReflection $methodReflection, MethodCall $methodCall, Scope $scope): Type|null
    {
        $types     = [];
        $supported = false;

        foreach (TypeUtils::flattenTypes($this->callHelper->receiverType($methodCall, $scope)) as $receiver) {
            if (! $receiver->hasMethod($methodReflection->getName())->yes()) {
                return null;
            }

            $method = $receiver->getMethod($methodReflection->getName(), $scope);

            if ($method->getDeclaringClass()->getName() !== Model::class) {
                $types[] = ParametersAcceptorSelector::selectFromArgs(
                    $scope,
                    $methodCall->getArgs(),
                    $method->getVariants(),
                    $method->getNamedArgumentsVariants(),
                )->getReturnType();

                continue;
            }

            $type = $method->getName() === 'getRouteKey'
                ? $this->modelHelper->getModelRouteKeyType($receiver)
                : $this->modelHelper->getModelKeyType($receiver);

            if ($type === null) {
                return null;
            }

            $types[]   = TypeCombinator::addNull($type);
            $supported = true;
        }

        return $supported ? TypeCombinator::union(...$types) : null;
    }
}
