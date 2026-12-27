<?php

declare(strict_types=1);

namespace CalebDW\PhpstanLaravel\Support;

use PhpParser\Node\Arg;
use PhpParser\Node\Expr;
use PhpParser\Node\Expr\CallLike;
use PhpParser\Node\Expr\FuncCall;
use PhpParser\Node\Expr\MethodCall;
use PhpParser\Node\Expr\New_;
use PhpParser\Node\Expr\NullsafeMethodCall;
use PhpParser\Node\Expr\StaticCall;
use PhpParser\Node\Identifier;
use PhpParser\Node\Name;
use PHPStan\Analyser\ArgumentsNormalizer;
use PHPStan\Analyser\Scope;
use PHPStan\DependencyInjection\AutowiredService;
use PHPStan\Reflection\ExtendedMethodReflection;
use PHPStan\Reflection\MethodReflection;
use PHPStan\Reflection\ParametersAcceptorSelector;
use PHPStan\Reflection\ReflectionProvider;
use PHPStan\Type\MixedType;
use PHPStan\Type\Type;
use PHPStan\Type\TypeCombinator;

use function array_intersect;
use function array_values;
use function collect;

/**
 * @phpstan-type FunctionArg array{
 *     functions: list<string>,
 *     parameter: string,
 *     position: int
 * }
 * @phpstan-type MethodArg array{
 *     methods: list<string>,
 *     parameter: string,
 *     position: int,
 *     receivers?: list<class-string>,
 *     trait?: class-string
 * }
 */
#[AutowiredService]
final class CallHelper
{
    public function __construct(
        private TypeHelper $typeHelper,
        private ReflectionProvider $reflectionProvider,
    ) {
    }

    /**
     * @param list<FunctionArg> $functions
     * @param list<MethodArg>   $methods
     */
    public function matchingArg(CallLike $node, Scope $scope, array $functions = [], array $methods = []): Expr|null
    {
        $names = $this->callNames($node, $scope);

        if ($names === []) {
            return null;
        }

        if ($node instanceof FuncCall) {
            return collect($functions)
                ->reject(static fn ($f) => array_intersect($names, $f['functions']) === [])
                ->map(static fn ($f) => $node->getArg($f['parameter'], $f['position'])?->value)
                ->filter()
                ->first();
        }

        if (! $node instanceof MethodCall && ! $node instanceof NullsafeMethodCall && ! $node instanceof StaticCall) {
            return null;
        }

        $receiver = $this->receiverType($node, $scope);

        return collect($methods)
            ->filter(function (array $method) use ($names, $receiver): bool {
                if (array_intersect($names, $method['methods']) === []) {
                    return false;
                }

                $trait     = $method['trait'] ?? null;
                $receivers = $method['receivers'] ?? null;

                return ($receivers !== null && $this->typeHelper->isCalledOn($receiver, $receivers))
                    || ($trait !== null && $this->typeHelper->usesTrait($receiver, $trait));
            })
            ->map(static fn ($m) => $node->getArg($m['parameter'], $m['position'])?->value)
            ->filter()
            ->first();
    }

    /** @param class-string|array<class-string> $classes */
    public function isCalledOn(MethodCall|New_|NullsafeMethodCall|StaticCall $node, Scope $scope, string|array $classes): bool
    {
        return $this->typeHelper->isCalledOn($this->receiverType($node, $scope), $classes);
    }

    /** @return list<Arg>|null */
    public function arguments(CallLike $node, Scope $scope): array|null
    {
        if ($node->isFirstClassCallable()) {
            return null;
        }

        $args = $node->getArgs();

        if (collect($args)->every(static fn ($a) => $a->name === null)) {
            return array_values($args);
        }

        if ($node instanceof FuncCall && $node->name instanceof Name && $this->reflectionProvider->hasFunction($node->name, $scope)) {
            $reflection = $this->reflectionProvider->getFunction($node->name, $scope);
        } elseif (($node instanceof MethodCall || $node instanceof NullsafeMethodCall || $node instanceof StaticCall) && $node->name instanceof Identifier) {
            $reflection = $scope->getMethodReflection($this->receiverType($node, $scope), $node->name->toString());
        } else {
            return null;
        }

        if ($reflection === null) {
            return null;
        }

        return ArgumentsNormalizer::reorderArgs(
            ParametersAcceptorSelector::selectFromArgs($scope, $args, $reflection->getVariants(), $reflection->getNamedArgumentsVariants()),
            $args,
        );
    }

    public function returnType(MethodReflection $method, CallLike $call, Scope $scope): Type
    {
        return ParametersAcceptorSelector::selectFromArgs(
            $scope,
            $call->getArgs(),
            $method->getVariants(),
            $method instanceof ExtendedMethodReflection ? $method->getNamedArgumentsVariants() : null,
        )->getReturnType();
    }

    public function receiverType(MethodCall|New_|NullsafeMethodCall|StaticCall $node, Scope $scope): Type
    {
        if ($node instanceof New_) {
            if ($node->class instanceof Name) {
                return $scope->resolveTypeByName($node->class)->getObjectTypeOrClassStringObjectType();
            }

            if (! $node->class instanceof Expr) {
                return new MixedType();
            }

            return $scope->getType($node->class)->getObjectTypeOrClassStringObjectType();
        }

        if ($node instanceof StaticCall) {
            $type = $node->class instanceof Name
                ? $scope->resolveTypeByName($node->class)
                : $scope->getType($node->class);

            return TypeCombinator::removeNull($type)->getObjectTypeOrClassStringObjectType();
        }

        return $scope->getType($node->var);
    }

    /** @return list<Expr> */
    public function argValues(CallLike $node): array
    {
        if ($node->isFirstClassCallable()) {
            return [];
        }

        return collect($node->getArgs())
            ->map(static fn ($a) => $a->value)
            ->values()
            ->all();
    }

    /**
     * @param string|array<string> $names
     *
     * @return list<string>
     */
    public function matchingNames(CallLike $node, Scope $scope, string|array $names): array
    {
        return array_values(array_intersect($this->callNames($node, $scope), (array) $names));
    }

    /** @return list<string> */
    public function callNames(CallLike $node, Scope $scope): array
    {
        if ($node instanceof FuncCall) {
            if ($node->name instanceof Name) {
                $name = $this->reflectionProvider->resolveFunctionName($node->name, $scope);

                return $name === null ? [] : [$name];
            }

            return $this->typeHelper->constantStrings($scope->getType($node->name));
        }

        if (! $node instanceof MethodCall && ! $node instanceof NullsafeMethodCall && ! $node instanceof StaticCall) {
            return [];
        }

        if ($node->name instanceof Identifier) {
            return [$node->name->toString()];
        }

        return $this->typeHelper->constantStrings($scope->getType($node->name));
    }
}
