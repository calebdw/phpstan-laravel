<?php

declare(strict_types=1);

namespace CalebDW\PhpstanLaravel\Support;

use CalebDW\PhpstanLaravel\Reflection\EloquentBuilderMethodReflection;
use Closure;
use Illuminate\Database\Eloquent\Model;
use OutOfBoundsException;
use PHPStan\Analyser\DeclarationDependencyTracker;
use PHPStan\DependencyInjection\AutowiredService;
use PHPStan\Reflection\ClassReflection;
use PHPStan\Type\ClosureTypeFactory;
use PHPStan\Type\Type;
use ReflectionFunction;
use ReflectionProperty;

use function array_key_exists;
use function is_array;
use function sprintf;

#[AutowiredService]
final class DynamicRelationHelper
{
    /** @var array<string, array<string, Closure>> */
    private array $resolvers = [];

    /** @var array<string, EloquentBuilderMethodReflection> */
    private array $relations = [];

    /** @var array<array-key, mixed>|null */
    private array|null $registered = null;

    public function __construct(
        private ClosureBodyHelper $closureHelper,
        private ClosureTypeFactory $closureTypeFactory,
        private DeclarationDependencyTracker $dependencyTracker,
    ) {
    }

    public function hasRelation(ClassReflection $class, string $name): bool
    {
        return array_key_exists($name, $this->resolvers($class));
    }

    public function getRelation(ClassReflection $class, string $name): EloquentBuilderMethodReflection
    {
        $key = $class->getCacheKey() . '::' . $name;

        if (isset($this->relations[$key])) {
            return $this->relations[$key];
        }

        $resolver = $this->resolvers($class)[$name] ?? throw new OutOfBoundsException(sprintf('Dynamic relation %s::%s() is not registered.', $class->getName(), $name));
        $type     = $this->closureHelper->resolveRelation($resolver, $class, $name)
            ?? $this->closureTypeFactory->fromClosureObject($resolver);

        return $this->relations[$key] = new EloquentBuilderMethodReflection($name, $class, [], $type->getReturnType());
    }

    public function getRelationType(ClassReflection $class, string $name): Type
    {
        return $this->getRelation($class, $name)->getVariants()[0]->getReturnType();
    }

    /** @return array<string, Closure> */
    private function resolvers(ClassReflection $class): array
    {
        $key = $class->getName();

        if (array_key_exists($key, $this->resolvers)) {
            return $this->resolvers[$key];
        }

        if (! $class->is(Model::class)) {
            return $this->resolvers[$key] = [];
        }

        $this->registered ??= (new ReflectionProperty(Model::class, 'relationResolvers'))->getValue();
        $resolvers          = [];

        foreach ([$key, ...$class->getParentClassesNames()] as $parent) {
            $registered = $this->registered[$parent] ?? [];

            if (! is_array($registered)) {
                continue;
            }

            foreach ($registered as $name => $resolver) {
                if (! $resolver instanceof Closure || array_key_exists($name, $resolvers)) {
                    continue;
                }

                $resolvers[(string) $name] = $resolver;
                $file                      = (new ReflectionFunction($resolver))->getFileName();

                if ($file === false) {
                    continue;
                }

                $this->dependencyTracker->trackFileDependency($class, $file);
            }
        }

        return $this->resolvers[$key] = $resolvers;
    }
}
