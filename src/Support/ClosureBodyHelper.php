<?php

declare(strict_types=1);

namespace CalebDW\PhpstanLaravel\Support;

use CalebDW\PhpstanLaravel\Reflection\SimpleParameterReflection;
use Closure;
use PhpParser\Node\Expr;
use PhpParser\Node\Expr\ArrowFunction;
use PhpParser\Node\Expr\Closure as ClosureNode;
use PhpParser\Node\FunctionLike;
use PhpParser\NodeFinder;
use PHPStan\Analyser\MutatingScope;
use PHPStan\Analyser\Scope;
use PHPStan\Analyser\ScopeContext;
use PHPStan\Analyser\ScopeFactory;
use PHPStan\DependencyInjection\AutowiredParameter;
use PHPStan\DependencyInjection\AutowiredService;
use PHPStan\Parser\Parser;
use PHPStan\Reflection\ClassReflection;
use PHPStan\Reflection\ReflectionProvider;
use PHPStan\Type\CallableType;
use PHPStan\Type\ClosureType;
use PHPStan\Type\MixedType;
use PHPStan\Type\Type;
use ReflectionFunction;

use function array_filter;
use function array_key_exists;
use function array_map;
use function array_values;
use function count;
use function is_file;
use function rescue;

#[AutowiredService]
final class ClosureBodyHelper
{
    /** @var array<string, ClosureType|null> */
    private array $types = [];

    public function __construct(
        private ScopeFactory $scopeFactory,
        #[AutowiredParameter(ref: '@cachedRichParser')]
        private Parser $parser,
        private ReflectionProvider $reflectionProvider,
    ) {
    }

    public function resolveMacro(Closure $closure, ClassReflection $class, string $method): ClosureType|null
    {
        return $this->resolveInScope($closure, $class, $class->getCacheKey() . '::' . $method);
    }

    public function resolveRelation(Closure $closure, ClassReflection $class, string $relation): ClosureType|null
    {
        $scopeClass = (new ReflectionFunction($closure))->getClosureScopeClass()?->getName();
        $scope      = $scopeClass !== null && $this->reflectionProvider->hasClass($scopeClass)
            ? $this->reflectionProvider->getClass($scopeClass)
            : null;

        return $this->resolveInScope($closure, $scope, 'relation:' . $class->getCacheKey() . '::' . $relation, [$class->getObjectType()]);
    }

    /** @param list<Type> $parameterTypes */
    public function returnTypeFromCallable(Expr $callable, array $parameterTypes, Scope $scope): Type|null
    {
        return $this->typeFromCallable($callable, $parameterTypes, $scope)?->getReturnType();
    }

    /** @param list<Type> $parameterTypes */
    private function typeFromCallable(Expr $callable, array $parameterTypes, Scope $scope): ClosureType|null
    {
        if ($parameterTypes !== []) {
            /** @phpstan-ignore phpstanApi.class */
            if (! $scope instanceof MutatingScope) {
                return null;
            }

            $parameters = array_map(static fn ($t) => new SimpleParameterReflection('param', $t), $parameterTypes);

            /** @phpstan-ignore phpstanApi.method */
            $scope = $scope->pushInFunctionCall(
                null,
                new SimpleParameterReflection('callback', new CallableType($parameters, new MixedType())),
                false,
            );
        }

        $type = $scope->getType($callable);

        return $type instanceof ClosureType ? $type : null;
    }

    /** @param list<Type> $parameterTypes */
    private function resolveInScope(Closure $closure, ClassReflection|null $class, string $key, array $parameterTypes = []): ClosureType|null
    {
        if (array_key_exists($key, $this->types)) {
            return $this->types[$key];
        }

        return RecursionGuard::run(self::class . ':' . $key, fn () => $this->types[$key] = rescue(
            fn () => $this->fromSource($closure, $class, $parameterTypes),
            report: false,
        ));
    }

    /** @param list<Type> $parameterTypes */
    private function fromSource(Closure $closure, ClassReflection|null $class, array $parameterTypes): ClosureType|null
    {
        $reflection = new ReflectionFunction($closure);
        $file       = $reflection->getFileName();
        $start      = $reflection->getStartLine();
        $end        = $reflection->getEndLine();

        if ($file === false || $start === false || $end === false || ! is_file($file) || $reflection->getStaticVariables() !== []) {
            return null;
        }

        $node = $this->findNode($file, $start, $end);

        if ($node === null) {
            return null;
        }

        $scope = $this->scopeFactory->create(ScopeContext::create($file));

        if ($class !== null) {
            $scope = $scope->enterClass($class);
        }

        return $this->typeFromCallable($node, $parameterTypes, $scope);
    }

    private function findNode(string $file, int $start, int $end): ArrowFunction|ClosureNode|null
    {
        $nodes = array_values(array_filter(
            (new NodeFinder())->findInstanceOf($this->parser->parseFile($file), FunctionLike::class),
            static fn ($n) => ($n instanceof ClosureNode || $n instanceof ArrowFunction)
                && $n->getStartLine() === $start
                && $n->getEndLine() === $end,
        ));

        return count($nodes) === 1 ? $nodes[0] : null;
    }
}
