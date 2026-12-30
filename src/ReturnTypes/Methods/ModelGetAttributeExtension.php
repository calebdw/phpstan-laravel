<?php

declare(strict_types=1);

namespace CalebDW\PhpstanLaravel\ReturnTypes\Methods;

use CalebDW\PhpstanLaravel\Support\CallHelper;
use CalebDW\PhpstanLaravel\Support\TypeHelper;
use Illuminate\Database\Eloquent\Model;
use PhpParser\Node\Expr\MethodCall;
use PHPStan\Analyser\Scope;
use PHPStan\DependencyInjection\AutowiredService;
use PHPStan\Reflection\MethodReflection;
use PHPStan\Reflection\ParametersAcceptorSelector;
use PHPStan\Type\DynamicMethodReturnTypeExtension;
use PHPStan\Type\NullType;
use PHPStan\Type\Type;
use PHPStan\Type\TypeCombinator;
use PHPStan\Type\TypeUtils;

#[AutowiredService]
final class ModelGetAttributeExtension implements DynamicMethodReturnTypeExtension
{
    public function __construct(private CallHelper $callHelper, private TypeHelper $typeHelper)
    {
    }

    public function getClass(): string
    {
        return Model::class;
    }

    public function isMethodSupported(MethodReflection $methodReflection): bool
    {
        return $methodReflection->getName() === 'getAttribute';
    }

    public function getTypeFromMethodCall(MethodReflection $methodReflection, MethodCall $methodCall, Scope $scope): Type|null
    {
        $argument = $methodCall->getArg('key', 0);

        if ($argument === null) {
            return null;
        }

        $key = $scope->getType($argument->value);

        if (! $key->isString()->yes() || ! $key->isConstantScalarValue()->yes()) {
            return null;
        }

        $types = [];
        $keys  = $this->typeHelper->constantStrings($key);

        foreach (TypeUtils::flattenTypes($this->callHelper->receiverType($methodCall, $scope)) as $receiver) {
            if (! $receiver->hasMethod('getAttribute')->yes()) {
                return null;
            }

            $method = $receiver->getMethod('getAttribute', $scope);

            if ($method->getDeclaringClass()->getName() !== Model::class) {
                $types[] = ParametersAcceptorSelector::selectFromArgs(
                    $scope,
                    $methodCall->getArgs(),
                    $method->getVariants(),
                    $method->getNamedArgumentsVariants(),
                )->getReturnType();

                continue;
            }

            foreach ($keys as $name) {
                if ($name === '' || $name === '0') {
                    $types[] = new NullType();

                    continue;
                }

                if (! $receiver->hasInstanceProperty($name)->yes()) {
                    return null;
                }

                $property = $receiver->getInstanceProperty($name, $scope);

                if (! $property->isPublic()) {
                    return null;
                }

                $types[] = $property->getReadableType();
            }
        }

        return $types === [] ? null : TypeCombinator::union(...$types);
    }
}
