<?php

declare(strict_types=1);

namespace CalebDW\PhpstanLaravel\Parameters;

use CalebDW\PhpstanLaravel\Reflection\SimpleParameterReflection;
use CalebDW\PhpstanLaravel\Support\ResourceHelper;
use Illuminate\Http\Resources\Json\JsonResource;
use PhpParser\Node\Expr\MethodCall;
use PHPStan\Analyser\Scope;
use PHPStan\DependencyInjection\AutowiredService;
use PHPStan\Reflection\MethodReflection;
use PHPStan\Reflection\ParameterReflection;
use PHPStan\Type\ClosureType;
use PHPStan\Type\MethodParameterClosureTypeExtension;
use PHPStan\Type\MixedType;
use PHPStan\Type\Type;

#[AutowiredService]
final class ResourceWhenLoadedParameterExtension implements MethodParameterClosureTypeExtension
{
    public function __construct(private ResourceHelper $resourceHelper)
    {
    }

    public function isMethodSupported(MethodReflection $methodReflection, ParameterReflection $parameter): bool
    {
        return $methodReflection->getName() === 'whenLoaded'
            && $parameter->getName() === 'value'
            && $methodReflection->getDeclaringClass()->getName() === JsonResource::class;
    }

    public function getTypeFromMethodCall(MethodReflection $methodReflection, MethodCall $methodCall, ParameterReflection $parameter, Scope $scope): Type|null
    {
        $relationship = $methodCall->getArg('relationship', 0);

        if ($relationship === null) {
            return null;
        }

        $value = $this->resourceHelper->loadedValue($scope->getType($methodCall->var), $scope->getType($relationship->value), $scope);

        return $value === null ? null : new ClosureType([new SimpleParameterReflection('loaded', $value)], new MixedType());
    }
}
