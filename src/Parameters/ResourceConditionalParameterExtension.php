<?php

declare(strict_types=1);

namespace CalebDW\PhpstanLaravel\Parameters;

use CalebDW\PhpstanLaravel\Reflection\SimpleParameterReflection;
use CalebDW\PhpstanLaravel\Support\CallHelper;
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

use function in_array;

#[AutowiredService]
final class ResourceConditionalParameterExtension implements MethodParameterClosureTypeExtension
{
    public function __construct(private CallHelper $callHelper, private ResourceHelper $resourceHelper)
    {
    }

    public function isMethodSupported(MethodReflection $methodReflection, ParameterReflection $parameter): bool
    {
        return $parameter->getName() === 'value'
            && in_array($methodReflection->getName(), ['whenLoaded', 'whenHas', 'whenCounted', 'whenExistsLoaded', 'whenAggregated'], true)
            && $methodReflection->getDeclaringClass()->getName() === JsonResource::class;
    }

    public function getTypeFromMethodCall(MethodReflection $methodReflection, MethodCall $methodCall, ParameterReflection $parameter, Scope $scope): Type|null
    {
        $method       = $methodReflection->getName();
        $relationship = $methodCall->getArg($method === 'whenHas' ? 'attribute' : 'relationship', 0);

        if ($relationship === null) {
            return null;
        }

        $column    = $method === 'whenAggregated' ? $methodCall->getArg('column', 1) : null;
        $aggregate = $method === 'whenAggregated' ? $methodCall->getArg('aggregate', 2) : null;
        $value     = $this->resourceHelper->conditionalValue(
            $this->callHelper->receiverType($methodCall, $scope),
            $method,
            $scope->getType($relationship->value),
            $scope,
            $column === null ? null : $scope->getType($column->value),
            $aggregate === null ? null : $scope->getType($aggregate->value),
        );

        return $value === null ? null : new ClosureType([new SimpleParameterReflection('loaded', $value)], new MixedType());
    }
}
