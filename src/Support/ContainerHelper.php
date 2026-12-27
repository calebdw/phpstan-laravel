<?php

declare(strict_types=1);

namespace CalebDW\PhpstanLaravel\Support;

use Illuminate\Container\Container;
use Illuminate\Contracts\Config\Repository as ConfigRepository;
use Illuminate\Contracts\Container\Container as ContainerContract;
use PHPStan\DependencyInjection\AutowiredParameter;
use PHPStan\DependencyInjection\AutowiredService;
use PHPStan\Reflection\ReflectionProvider;
use PHPStan\Type\ConstantTypeHelper;
use PHPStan\Type\ErrorType;
use PHPStan\Type\GeneralizePrecision;
use PHPStan\Type\ObjectType;
use PHPStan\Type\Type;
use PHPStan\Type\TypeCombinator;

use function is_object;
use function rescue;

#[AutowiredService]
final class ContainerHelper
{
    public function __construct(
        private ReflectionProvider $reflectionProvider,
        #[AutowiredParameter(ref: '%laravel.strictContracts%')]
        private readonly bool $strictContracts = false,
    ) {
    }

    public function getContainer(): ContainerContract
    {
        return Container::getInstance();
    }

    public function resolve(string $abstract): mixed
    {
        return rescue(fn () => $this->getContainer()->make($abstract), report: false);
    }

    /** @param string|non-empty-list<string> $abstracts */
    public function getType(string|array $abstracts): Type
    {
        $types = [];

        foreach ((array) $abstracts as $abstract) {
            $types[] = $this->getTypeForName($abstract);
        }

        return TypeCombinator::union(...$types);
    }

    /**
     * Class names are taken at face value under strict contracts, and are also
     * the fallback when the container cannot build them here, so that code
     * depending on a contract is not typed as whatever concrete class happens
     * to be bound in this environment.
     */
    private function getTypeForName(string $abstract): Type
    {
        $isClassName = $this->reflectionProvider->hasClass($abstract);

        if ($this->strictContracts && $isClassName) {
            return new ObjectType($abstract);
        }

        $resolved = $this->resolve($abstract);

        if (is_object($resolved)) {
            return new ObjectType($resolved::class);
        }

        if ($resolved !== null) {
            // Not everything in the container is an object, e.g. paths. The
            // value belongs to the environment running the analysis, so only
            // its shape is kept - 'local' here does not mean the analysed code
            // always runs in the local environment.
            return ConstantTypeHelper::getTypeFromValue($resolved)
                ->generalize(GeneralizePrecision::lessSpecific());
        }

        return $isClassName ? new ObjectType($abstract) : new ErrorType();
    }

    public function getConfigRepository(): ConfigRepository|null
    {
        $config = $this->resolve('config');

        return $config instanceof ConfigRepository ? $config : null;
    }
}
