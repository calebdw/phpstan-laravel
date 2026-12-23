<?php

declare(strict_types=1);

namespace CalebDW\PhpstanLaravel\Support;

use Closure;
use PhpParser\Node;
use PhpParser\Node\Expr;
use PhpParser\Node\Expr\ArrowFunction;
use PhpParser\Node\Expr\Closure as ClosureNode;
use PhpParser\NodeFinder;
use PHPStan\Analyser\ScopeContext;
use PHPStan\Analyser\ScopeFactory;
use PHPStan\DependencyInjection\AutowiredParameter;
use PHPStan\DependencyInjection\AutowiredService;
use PHPStan\Parser\Parser;
use PHPStan\Reflection\ClassReflection;
use PHPStan\Type\ClosureType;
use ReflectionFunction;
use Throwable;

use function array_key_exists;
use function count;
use function is_file;

#[AutowiredService]
final class MacroClosureHelper
{
    /** @var array<string, ClosureType|null> */
    private array $types = [];

    public function __construct(
        private ScopeFactory $scopeFactory,
        #[AutowiredParameter(ref: '@cachedRichParser')]
        private Parser $parser,
    ) {
    }

    public function resolve(Closure $closure, ClassReflection $class, string $method): ClosureType|null
    {
        $key = $class->getCacheKey() . '::' . $method;

        if (array_key_exists($key, $this->types)) {
            return $this->types[$key];
        }

        return RecursionGuard::run(self::class . ':' . $key, function () use ($closure, $class, $key): ClosureType|null {
            try {
                return $this->types[$key] = $this->fromSource($closure, $class);
            } catch (Throwable) {
                return $this->types[$key] = null;
            }
        });
    }

    private function fromSource(Closure $closure, ClassReflection $class): ClosureType|null
    {
        $reflection = new ReflectionFunction($closure);
        $file       = $reflection->getFileName();

        if ($file === false || ! is_file($file) || $reflection->getStaticVariables() !== []) {
            return null;
        }

        $start   = $reflection->getStartLine();
        $end     = $reflection->getEndLine();
        $matches = static function (Node $node) use ($start, $end): bool {
            return ($node instanceof ClosureNode || $node instanceof ArrowFunction)
                && $node->getStartLine() === $start
                && $node->getEndLine() === $end;
        };
        $nodes   = (new NodeFinder())->find($this->parser->parseFile($file), $matches);

        if (count($nodes) !== 1 || ! $nodes[0] instanceof Expr) {
            return null;
        }

        $scope = $this->scopeFactory->create(ScopeContext::create($file))->enterClass($class);
        $type  = $scope->getType($nodes[0]);

        return $type instanceof ClosureType ? $type : null;
    }
}
