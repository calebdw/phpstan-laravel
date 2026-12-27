<?php

declare(strict_types=1);

namespace CalebDW\PhpstanLaravel\Support;

use Illuminate\Database\Eloquent\Attributes\UseResource;
use Illuminate\Database\Eloquent\Attributes\UseResourceCollection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Http\Resources\Json\ResourceCollection;
use Illuminate\Pagination\AbstractCursorPaginator;
use Illuminate\Pagination\AbstractPaginator;
use Illuminate\Support\Collection;
use PHPStan\DependencyInjection\AutowiredService;
use PHPStan\Reflection\ClassReflection;
use PHPStan\Reflection\ParametersAcceptorSelector;
use PHPStan\Reflection\ReflectionProvider;
use PHPStan\Type\BenevolentUnionType;
use PHPStan\Type\Generic\GenericObjectType;
use PHPStan\Type\IntegerType;
use PHPStan\Type\NeverType;
use PHPStan\Type\ObjectType;
use PHPStan\Type\StringType;
use PHPStan\Type\Type;
use PHPStan\Type\TypeCombinator;
use PHPStan\Type\TypeUtils;
use PHPStan\Type\VerbosityLevel;

use function array_filter;
use function array_key_exists;
use function in_array;

#[AutowiredService]
final class ResourceCollectionHelper
{
    /** @var array<string, Type|null> */
    private array $collectionTypes = [];

    /** @var array<string, Type|null> */
    private array $discoveredTypes = [];

    public function __construct(
        private ReflectionProvider $reflectionProvider,
        private ReflectionHelper $reflectionHelper,
        private ResourceHelper $resourceHelper,
        private CollectionHelper $collectionHelper,
    ) {
    }

    public function isFrameworkMethod(ClassReflection $class, string $method): bool
    {
        return $class->hasNativeMethod($method)
            && in_array($class->getNativeMethod($method)->getDeclaringClass()->getName(), [
                Collection::class,
                AbstractPaginator::class,
                AbstractCursorPaginator::class,
            ], true);
    }

    public function fromResourceClass(string $name, Type $input, bool $exact = true): Type|null
    {
        if (! $exact) {
            return null;
        }

        $key = $name . ' ' . $input->describe(VerbosityLevel::cache());

        if (array_key_exists($key, $this->collectionTypes)) {
            return $this->collectionTypes[$key];
        }

        return $this->collectionTypes[$key] = $this->resolveResourceClass($name, $input);
    }

    private function resolveResourceClass(string $name, Type $input): Type|null
    {
        if (! $this->reflectionProvider->hasClass($name)) {
            return null;
        }

        $class = $this->reflectionProvider->getClass($name);

        if (! $class->is(JsonResource::class) || $class->isAbstract()) {
            return null;
        }

        foreach (['collection', 'newCollection'] as $method) {
            $reflection = $class->getNativeMethod($method);

            if ($reflection->getDeclaringClass()->getName() === JsonResource::class) {
                continue;
            }

            $type = ParametersAcceptorSelector::selectFromTypes([$input], $reflection->getVariants(), false)->getReturnType();

            return (new ObjectType(ResourceCollection::class))->isSuperTypeOf($type)->yes() ? $type : null;
        }

        $key = $input->isIterable()->yes()
            ? $input->getIterableKeyType()
            : new BenevolentUnionType([new IntegerType(), new StringType()]);

        return new GenericObjectType(AnonymousResourceCollection::class, [$key, new ObjectType($name)]);
    }

    public function discover(Type $input, ClassReflection $receiver): Type|null
    {
        $key = $receiver->getCacheKey() . ' ' . $input->describe(VerbosityLevel::cache());

        if (array_key_exists($key, $this->discoveredTypes)) {
            return $this->discoveredTypes[$key];
        }

        return $this->discoveredTypes[$key] = $this->discoverForReceiver($input, $receiver);
    }

    private function discoverForReceiver(Type $input, ClassReflection $receiver): Type|null
    {
        foreach (['guessResourceCollection', 'resolveResourceFromAttribute', 'resolveResourceCollectionFromAttribute', 'isEmpty'] as $method) {
            if (! $this->isFrameworkMethod($receiver, $method)) {
                return null;
            }
        }

        foreach (['first', 'newResourceCollectionFromAttributes'] as $method) {
            if ($receiver->hasNativeMethod($method) && ! $this->isFrameworkMethod($receiver, $method)) {
                return null;
            }
        }

        if ($input->getIterableValueType() instanceof NeverType || $input->isIterableAtLeastOnce()->no()) {
            return new GenericObjectType(ResourceCollection::class, [new NeverType(), new NeverType()]);
        }

        $results = [];

        foreach (TypeUtils::flattenTypes($input->getIterableValueType()) as $member) {
            $classes = array_filter($member->getObjectClassReflections(), static fn ($c) => $c->is(Model::class));

            if ($classes === []) {
                return null;
            }

            foreach ($classes as $model) {
                $result = $this->forModel($model, $input);

                if ($result === null) {
                    return null;
                }

                $results[] = $result;

                if ($input->isIterableAtLeastOnce()->yes()) {
                    continue;
                }

                $results[] = new GenericObjectType(ResourceCollection::class, [
                    $result->getIterableKeyType(),
                    $result->getIterableValueType(),
                ]);
            }
        }

        return $results === [] ? null : TypeCombinator::union(...$results);
    }

    private function forModel(ClassReflection $model, Type $input): Type|null
    {
        $attribute = $this->reflectionHelper->attributeClassName($model, UseResourceCollection::class, false);

        if ($attribute !== null && $this->reflectionProvider->hasClass($attribute)) {
            return $this->namedCollection($attribute, $input);
        }

        $attribute = $this->reflectionHelper->attributeClassName($model, UseResource::class, false);

        if ($attribute !== null && $this->reflectionProvider->hasClass($attribute)) {
            return $this->fromResourceClass($attribute, $input);
        }

        $names = $this->resourceHelper->resourceNames($model);

        foreach ($names as $name) {
            if ($this->reflectionProvider->hasClass($name . 'Collection')) {
                return $this->namedCollection($name . 'Collection', $input);
            }
        }

        foreach ($names as $name) {
            if ($this->reflectionProvider->hasClass($name)) {
                return $this->fromResourceClass($name, $input);
            }
        }

        return null;
    }

    private function namedCollection(string $name, Type $input): Type|null
    {
        $class = $this->reflectionProvider->getClass($name);

        if (! $class->is(ResourceCollection::class) || $class->isAbstract()) {
            return null;
        }

        return $this->collectionHelper->generic($name, $input->getIterableKeyType(), (new ObjectType($name))->getIterableValueType());
    }
}
