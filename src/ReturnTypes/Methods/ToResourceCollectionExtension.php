<?php

declare(strict_types=1);

namespace CalebDW\PhpstanLaravel\ReturnTypes\Methods;

use CalebDW\PhpstanLaravel\Support\CallHelper;
use CalebDW\PhpstanLaravel\Support\ResourceCollectionHelper;
use CalebDW\PhpstanLaravel\Support\ResourceHelper;
use PhpParser\Node\Expr\MethodCall;
use PHPStan\Analyser\Scope;
use PHPStan\Reflection\MethodReflection;
use PHPStan\Type\DynamicMethodReturnTypeExtension;
use PHPStan\Type\Type;
use PHPStan\Type\TypeCombinator;
use PHPStan\Type\TypeUtils;

final class ToResourceCollectionExtension implements DynamicMethodReturnTypeExtension
{
    public function __construct(
        private ResourceHelper $resourceHelper,
        private ResourceCollectionHelper $collectionHelper,
        private CallHelper $callHelper,
        /** @var class-string */
        private string $class,
    ) {
    }

    public function getClass(): string
    {
        return $this->class;
    }

    public function isMethodSupported(MethodReflection $methodReflection): bool
    {
        return $methodReflection->getName() === 'toResourceCollection';
    }

    public function getTypeFromMethodCall(MethodReflection $methodReflection, MethodCall $methodCall, Scope $scope): Type|null
    {
        $argument     = $methodCall->getArg('resourceClass', 0);
        $argumentType = $argument === null ? null : $scope->getType($argument->value);
        $results      = [];

        foreach (TypeUtils::flattenTypes(TypeCombinator::removeNull($scope->getType($methodCall->var))) as $input) {
            $classes = $input->getObjectClassReflections();

            if ($classes === []) {
                $results[] = $this->callHelper->returnType($methodReflection, $methodCall, $scope);
            }

            foreach ($classes as $class) {
                if (! $class->hasMethod('toResourceCollection')) {
                    continue;
                }

                $method   = $class->getMethod('toResourceCollection', $scope);
                $fallback = $this->callHelper->returnType($method, $methodCall, $scope);

                $results[] = $this->collectionHelper->isFrameworkMethod($class, 'toResourceCollection')
                    ? $this->resourceHelper->resolveClassArgument(
                        $argumentType,
                        fn ($n, $e) => $this->collectionHelper->fromResourceClass($n, $input, $e),
                        fn () => $this->collectionHelper->discover($input, $class),
                        $fallback,
                    )
                    : $fallback;
            }
        }

        return $results === [] ? null : TypeCombinator::union(...$results);
    }
}
