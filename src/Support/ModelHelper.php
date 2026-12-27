<?php

declare(strict_types=1);

namespace CalebDW\PhpstanLaravel\Support;

use Illuminate\Database\Eloquent\Model;
use PHPStan\Analyser\OutOfClassScope;
use PHPStan\DependencyInjection\AutowiredService;
use PHPStan\Reflection\ClassReflection;
use PHPStan\Reflection\ReflectionProvider;
use PHPStan\Type\BenevolentUnionType;
use PHPStan\Type\IntegerType;
use PHPStan\Type\StringType;
use PHPStan\Type\Type;
use PHPStan\Type\TypeCombinator;
use PHPStan\Type\TypeUtils;
use Throwable;

use function array_key_exists;
use function is_string;

#[AutowiredService]
final class ModelHelper
{
    /** @var array<class-string, Model|null> */
    private array $instances = [];

    public function __construct(private ReflectionProvider $reflectionProvider)
    {
    }

    /** @param ClassReflection|class-string<Model> $model */
    public function getModelInstance(ClassReflection|string $model): Model|null
    {
        if (is_string($model)) {
            if (array_key_exists($model, $this->instances)) {
                return $this->instances[$model];
            }

            if (! $this->reflectionProvider->hasClass($model)) {
                return $this->instances[$model] = null;
            }

            $model = $this->reflectionProvider->getClass($model);
        }

        if (! $model->is(Model::class) || $model->isAbstract()) {
            return null;
        }

        $className = $model->getName();

        if (array_key_exists($className, $this->instances)) {
            return $this->instances[$className];
        }

        try {
            /** @var Model $modelInstance */
            $modelInstance = $model->getNativeReflection()->newInstance();
        } catch (Throwable) {
            try {
                /** @var Model $modelInstance */
                $modelInstance = $model->getNativeReflection()->newInstanceWithoutConstructor();
            } catch (Throwable) {
                return $this->instances[$className] = null;
            }
        }

        return $this->instances[$className] = $modelInstance;
    }

    public function getModelKeyType(Type $modelType): Type
    {
        $types       = [];
        $defaultType = new BenevolentUnionType([new IntegerType(), new StringType()]);

        foreach ($modelType->getObjectClassReflections() as $classReflection) {
            $model = $this->getModelInstance($classReflection);

            if ($model === null) {
                continue;
            }

            $types[] = match ($model->getKeyType()) {
                'int', 'integer' => new IntegerType(),
                'string' => new StringType(),
                default => $defaultType,
            };
        }

        return $types === [] ? $defaultType : TypeCombinator::union(...$types);
    }

    public function getModelRouteKeyType(Type $modelType): Type|null
    {
        $types = [];

        foreach (TypeUtils::flattenTypes($modelType) as $receiver) {
            $classes = $receiver->getObjectClassReflections();

            if ($classes === []) {
                return null;
            }

            foreach ($classes as $classReflection) {
                $model = $this->getModelInstance($classReflection);

                if ($model === null) {
                    return null;
                }

                try {
                    $name = $model->getRouteKeyName();

                    if ($name === $model->getKeyName()) {
                        $types[] = $this->getModelKeyType($receiver);

                        continue;
                    }

                    if ($receiver->hasInstanceProperty($name)->no()) {
                        return null;
                    }

                    $types[] = $receiver->getInstanceProperty($name, new OutOfClassScope())->getReadableType();
                } catch (Throwable) {
                    return null;
                }
            }
        }

        return $types === [] ? null : TypeCombinator::union(...$types);
    }
}
