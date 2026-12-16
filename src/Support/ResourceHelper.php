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

        $name = $model->getName();

        if (! Str::contains($name, '\\Models\\')) {
            return null;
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

        foreach ([$resource . 'Resource', $resource] as $candidate) {
            if ($this->reflectionProvider->hasClass($candidate)) {
                return $this->resourceType($candidate);
            }
        }

        return null;
    }

    public function loadedValue(Type $resource, Type $names, Scope $scope): Type|null
    {
        if (! $names->isConstantScalarValue()->yes() || $names->getConstantStrings() === []) {
            return null;
        }

        $results = [];

        foreach (TypeUtils::flattenTypes($resource) as $member) {
            $models = $this->underlyingModel($member, $scope);

            if ($models === null) {
                return null;
            }

            foreach (TypeUtils::flattenTypes($models) as $model) {
                foreach ($names->getConstantStrings() as $name) {
                    $results[] = $model->hasInstanceProperty($name->getValue())->yes()
                        ? TypeCombinator::removeNull($model->getInstanceProperty($name->getValue(), $scope)->getReadableType())
                        : new MixedType();
                }
            }
        }

        return $results === [] ? null : TypeCombinator::union(...$results);
    }

    private function underlyingModel(Type $resource, Scope $scope): Type|null
    {
        foreach ($resource->getObjectClassReflections() as $class) {
            if (! $class->hasNativeMethod('whenLoaded') || $class->getNativeMethod('whenLoaded')->getDeclaringClass()->getName() !== JsonResource::class) {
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

        foreach ($resource->getObjectClassReflections() as $class) {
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
