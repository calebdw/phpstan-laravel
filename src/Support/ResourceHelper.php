<?php

declare(strict_types=1);

namespace CalebDW\PhpstanLaravel\Support;

use Composer\InstalledVersions;
use Illuminate\Database\Eloquent\Attributes\UseResource;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\Str;
use PHPStan\Analyser\Scope;
use PHPStan\DependencyInjection\AutowiredService;
use PHPStan\Reflection\ClassReflection;
use PHPStan\Reflection\ReflectionProvider;
use PHPStan\Type\BooleanType;
use PHPStan\Type\Constant\ConstantStringType;
use PHPStan\Type\MixedType;
use PHPStan\Type\ObjectType;
use PHPStan\Type\Type;
use PHPStan\Type\TypeCombinator;
use PHPStan\Type\TypeUtils;

use function array_key_exists;
use function class_basename;
use function version_compare;

#[AutowiredService]
final class ResourceHelper
{
    /** @var array<string, Type|null> */
    private array $resourceTypes = [];

    /** @var array<string, Type|null> */
    private array $defaultResources = [];

    public function __construct(
        private ReflectionProvider $reflectionProvider,
        private ReflectionHelper $reflectionHelper,
        private BuilderHelper $builderHelper,
    ) {
    }

    public function resourceType(string $name): Type|null
    {
        if (array_key_exists($name, $this->resourceTypes)) {
            return $this->resourceTypes[$name];
        }

        return $this->resourceTypes[$name] = $this->findResourceType($name);
    }

    private function findResourceType(string $name): Type|null
    {
        if (! $this->reflectionProvider->hasClass($name)) {
            return null;
        }

        $class = $this->reflectionProvider->getClass($name);

        if (! $class->is(JsonResource::class) || $class->isAbstract()) {
            return null;
        }

        if ($class->getNativeMethod('make')->getDeclaringClass()->getName() !== JsonResource::class) {
            return null;
        }

        return new ObjectType($name);
    }

    public function defaultResource(ClassReflection $model): Type|null
    {
        $key = $model->getCacheKey();

        if (array_key_exists($key, $this->defaultResources)) {
            return $this->defaultResources[$key];
        }

        return $this->defaultResources[$key] = $this->discoverResource($model);
    }

    private function discoverResource(ClassReflection $model): Type|null
    {
        foreach (['guessResource', 'resolveResourceFromAttribute', 'guessResourceName'] as $method) {
            if (! $model->hasNativeMethod($method) || $model->getNativeMethod($method)->getDeclaringClass()->getName() !== Model::class) {
                return null;
            }
        }

        $attribute = $this->reflectionHelper->attributeClassName($model, UseResource::class, false);

        if ($attribute !== null && $this->reflectionProvider->hasClass($attribute)) {
            return $this->resourceType($attribute);
        }

        foreach ($this->resourceNames($model) as $candidate) {
            if ($this->reflectionProvider->hasClass($candidate)) {
                return $this->resourceType($candidate);
            }
        }

        return null;
    }

    /** @return list<string> */
    public function resourceNames(ClassReflection $model): array
    {
        if (! $model->hasNativeMethod('guessResourceName') || $model->getNativeMethod('guessResourceName')->getDeclaringClass()->getName() !== Model::class) {
            return [];
        }

        $name = $model->getName();

        if (! Str::contains($name, '\\Models\\')) {
            return [];
        }

        $relative = Str::after($name, '\\Models\\');

        if (Str::contains($relative, '\\')) {
            $basename = class_basename($name);
            $version  = InstalledVersions::getVersion('laravel/framework')
                ?? InstalledVersions::getVersion('illuminate/database')
                ?? '0';
            $relative = (version_compare($version, '13.0.0.0', '>=')
                ? Str::beforeLast($relative, '\\' . $basename)
                : Str::before($relative, '\\' . $basename)) . '\\' . $basename;
        }

        $resource = Str::before($name, '\\Models') . '\\Http\\Resources\\' . $relative;

        return [$resource . 'Resource', $resource];
    }

    /**
     * @param callable(string, bool): (Type|null) $resolve
     * @param callable(): (Type|null)             $discover
     */
    public function resolveClassArgument(Type|null $argument, callable $resolve, callable $discover, Type $fallback): Type
    {
        if ($argument === null) {
            return $discover() ?? $fallback;
        }

        $results = [];

        foreach (TypeUtils::flattenTypes($argument) as $type) {
            if ($type->isNull()->yes()) {
                $results[] = $discover() ?? $fallback;
                continue;
            }

            $strings = $type->getConstantStrings();

            if ($strings !== []) {
                foreach ($strings as $string) {
                    $results[] = $resolve($string->getValue(), true) ?? $fallback;
                }

                continue;
            }

            $classes = $type->isClassString()->yes() ? $type->getClassStringObjectType()->getObjectClassReflections() : [];

            if ($classes === []) {
                $results[] = $fallback;
            }

            foreach ($classes as $class) {
                $results[] = $resolve($class->getName(), $class->isFinal()) ?? $fallback;
            }
        }

        return $results === [] ? $fallback : TypeCombinator::union(...$results);
    }

    public function conditionalValue(
        Type $resource,
        string $method,
        Type $names,
        Scope $scope,
        Type|null $columns = null,
        Type|null $aggregates = null,
    ): Type|null {
        $properties = $this->conditionalProperties($method, $names, $columns, $aggregates);

        if ($properties === null) {
            return null;
        }

        $results = [];

        foreach (TypeUtils::flattenTypes($resource) as $member) {
            $models = $this->underlyingModel($member, $method, $scope);

            if ($models === null) {
                return null;
            }

            foreach (TypeUtils::flattenTypes($models) as $model) {
                foreach ($properties as [$property, $relationship]) {
                    $value     = $this->conditionalProperty($model, $method, $property, $relationship, $scope);
                    $results[] = $method === 'whenHas' ? $value : TypeCombinator::removeNull($value);
                }
            }
        }

        return $results === [] ? null : TypeCombinator::union(...$results);
    }

    private function conditionalProperty(Type $model, string $method, string $property, string $relationship, Scope $scope): Type
    {
        if ($model->hasInstanceProperty($property)->yes()) {
            return $model->getInstanceProperty($property, $scope)->getReadableType();
        }

        if ($method === 'whenExistsLoaded') {
            $relation = $model->hasMethod($relationship)->yes()
                ? $relationship
                : Str::camel(Str::beforeLast($property, '_exists'));

            if ($model->hasMethod($relation)->yes() && $this->builderHelper->relationType($model, new ConstantStringType($relation)) !== null) {
                return new BooleanType();
            }
        }

        return new MixedType();
    }

    /** @return list<array{string, string}>|null */
    private function conditionalProperties(string $method, Type $names, Type|null $columns, Type|null $aggregates): array|null
    {
        if (! $names->isString()->yes() || ! $names->isConstantScalarValue()->yes()) {
            return null;
        }

        if ($method === 'whenAggregated') {
            return $this->aggregateProperties($names, $columns, $aggregates);
        }

        $properties = [];

        foreach ($names->getConstantStrings() as $name) {
            $relationship = $name->getValue();

            $properties[] = [
                match ($method) {
                    'whenCounted' => Str::finish(Str::snake($relationship), '_count'),
                    'whenExistsLoaded' => Str::finish(Str::snake($relationship), '_exists'),
                    default => $relationship,
                },
                $relationship,
            ];
        }

        return $properties;
    }

    /** @return list<array{string, string}>|null */
    private function aggregateProperties(Type $names, Type|null $columns, Type|null $aggregates): array|null
    {
        if (
            $columns === null || $aggregates === null
            || ! $columns->isString()->yes() || ! $columns->isConstantScalarValue()->yes()
            || ! $aggregates->isString()->yes() || ! $aggregates->isConstantScalarValue()->yes()
        ) {
            return null;
        }

        $properties = [];

        foreach ($names->getConstantStrings() as $name) {
            foreach ($columns->getConstantStrings() as $column) {
                foreach ($aggregates->getConstantStrings() as $aggregate) {
                    $properties[] = [
                        Str::finish(Str::snake($name->getValue()) . '_' . $aggregate->getValue() . '_', $column->getValue()),
                        $name->getValue(),
                    ];
                }
            }
        }

        return $properties;
    }

    private function underlyingModel(Type $resource, string $method, Scope $scope): Type|null
    {
        $classes = $resource->getObjectClassReflections();

        foreach ($classes as $class) {
            if (! $class->hasNativeMethod($method) || $class->getNativeMethod($method)->getDeclaringClass()->getName() !== JsonResource::class) {
                return null;
            }
        }

        $modelType = new ObjectType(Model::class);

        if ($resource->hasInstanceProperty('resource')->yes()) {
            $declared = $resource->getInstanceProperty('resource', $scope)->getReadableType();

            if ($modelType->isSuperTypeOf($declared)->yes()) {
                return $declared;
            }
        }

        $models = [];

        foreach ($classes as $class) {
            foreach ($class->getAncestors() as $ancestor) {
                foreach ($ancestor->getResolvedMixinTypes() as $mixin) {
                    if (! $modelType->isSuperTypeOf($mixin)->yes()) {
                        continue;
                    }

                    $models[] = $mixin;
                }
            }
        }

        return $models === [] ? null : TypeCombinator::union(...$models);
    }
}
