<?php

declare(strict_types=1);

namespace CalebDW\PhpstanLaravel\ReturnTypes\StaticMethods;

use CalebDW\PhpstanLaravel\Support\CallHelper;
use CalebDW\PhpstanLaravel\Support\ResourceCollectionHelper;
use CalebDW\PhpstanLaravel\Support\ResourceHelper;
use Illuminate\Http\Resources\Json\JsonResource;
use PhpParser\Node\Expr;
use PhpParser\Node\Expr\StaticCall;
use PHPStan\Analyser\Scope;
use PHPStan\DependencyInjection\AutowiredService;
use PHPStan\Reflection\MethodReflection;
use PHPStan\Type\DynamicStaticMethodReturnTypeExtension;
use PHPStan\Type\Type;
use PHPStan\Type\TypeCombinator;
use PHPStan\Type\TypeUtils;

#[AutowiredService]
final class JsonResourceCollectionExtension implements DynamicStaticMethodReturnTypeExtension
{
    public function __construct(
        private ResourceCollectionHelper $collectionHelper,
        private ResourceHelper $resourceHelper,
        private CallHelper $callHelper,
    ) {
    }

    public function getClass(): string
    {
        return JsonResource::class;
    }

    public function isStaticMethodSupported(MethodReflection $methodReflection): bool
    {
        return $methodReflection->getName() === 'collection'
            && $methodReflection->getDeclaringClass()->getName() === JsonResource::class;
    }

    public function getTypeFromStaticMethodCall(MethodReflection $methodReflection, StaticCall $methodCall, Scope $scope): Type|null
    {
        $argument = $methodCall->getArg('resource', 0);

        if ($argument === null) {
            return null;
        }

        $input    = $scope->getType($argument->value);
        $results  = [];
        $fallback = $this->callHelper->returnType($methodReflection, $methodCall, $scope);

        if ($methodCall->class instanceof Expr) {
            return $this->resourceHelper->resolveClassArgument(
                TypeCombinator::removeNull($scope->getType($methodCall->class)),
                fn ($n, $e) => $this->collectionHelper->fromResourceClass($n, $input, $e),
                static fn () => null,
                $fallback,
            );
        }

        foreach (TypeUtils::flattenTypes($this->callHelper->receiverType($methodCall, $scope)) as $receiver) {
            $classes = $receiver->getObjectClassReflections();

            if ($classes === []) {
                $results[] = $fallback;
            }

            foreach ($classes as $class) {
                $results[] = $this->collectionHelper->fromResourceClass(
                    $class->getName(),
                    $input,
                    ! $methodCall->class->isSpecialClassName() || $class->isFinal(),
                ) ?? $fallback;
            }
        }

        return $results === [] ? null : TypeCombinator::union(...$results);
    }
}
