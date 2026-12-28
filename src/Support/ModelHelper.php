<?php

declare(strict_types=1);

namespace CalebDW\PhpstanLaravel\Support;

use Illuminate\Database\Eloquent\Model;
use PHPStan\Analyser\OutOfClassScope;
use PHPStan\DependencyInjection\AutowiredService;
use PHPStan\Reflection\ClassReflection;
use PHPStan\Reflection\ReflectionProvider;
use PHPStan\Type\BenevolentUnionType;
use PHPStan\Type\Constant\ConstantArrayTypeBuilder;
use PHPStan\Type\Constant\ConstantStringType;
use PHPStan\Type\IntegerType;
use PHPStan\Type\StringType;
use PHPStan\Type\Type;
use PHPStan\Type\TypeCombinator;
use PHPStan\Type\TypeUtils;

use function array_key_exists;
use function is_string;
use function rescue;
use function str_contains;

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

        $modelInstance = rescue(
            static fn () => $model->getNativeReflection()->newInstance(),
            static fn () => rescue(static fn () => $model->getNativeReflection()->newInstanceWithoutConstructor(), report: false),
            report: false,
        );

        return $this->instances[$className] = $modelInstance instanceof Model ? $modelInstance : null;
    }

    public function getQualifiedColumnType(Type $models, Type $columns): Type|null
    {
        if (! $columns->isString()->yes() || ! $columns->isConstantScalarValue()->yes()) {
            return null;
        }

        $types   = [];
        $strings = $columns->getConstantStrings();

        foreach (TypeUtils::flattenTypes($models) as $receiver) {
            $classes = $receiver->getObjectClassReflections();

            if ($classes === []) {
                return null;
            }

            foreach ($classes as $class) {
                if (! $class->is(Model::class) || $class->getNativeMethod('qualifyColumn')->getDeclaringClass()->getName() !== Model::class) {
                    return null;
                }

                $model = $this->getModelInstance($class);

                if ($model === null) {
                    return null;
                }

                foreach ($strings as $column) {
                    $name    = $column->getValue();
                    $types[] = new ConstantStringType(str_contains($name, '.') ? $name : $model->getTable() . '.' . $name);
                }
            }
        }

        return $types === [] ? null : TypeCombinator::union(...$types);
    }

    public function getQualifiedColumnsType(Type $models, Type $columns): Type|null
    {
        if (! $columns->isConstantArray()->yes()) {
            return null;
        }

        $types = [];

        foreach (TypeUtils::flattenTypes($models) as $model) {
            $classes = $model->getObjectClassReflections();

            if ($classes === []) {
                return null;
            }

            foreach ($classes as $class) {
                if (! $class->is(Model::class) || $class->getNativeMethod('qualifyColumns')->getDeclaringClass()->getName() !== Model::class) {
                    return null;
                }
            }

            foreach ($columns->getConstantArrays() as $array) {
                if ($array->isUnsealed()->yes()) {
                    return null;
                }

                $builder = ConstantArrayTypeBuilder::createEmpty();

                foreach ($array->getKeyTypes() as $i => $key) {
                    $type = $this->getQualifiedColumnType($model, $array->getValueTypes()[$i]);

                    if ($type === null) {
                        return null;
                    }

                    $builder->setOffsetValueType($key, $type, $array->isOptionalKey($i));
                }

                $types[] = $builder->getArray();
            }
        }

        return $types === [] ? null : TypeCombinator::union(...$types);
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

                $type = rescue(function () use ($model, $receiver): Type|null {
                    $name = $model->getRouteKeyName();

                    if ($name === $model->getKeyName()) {
                        return $this->getModelKeyType($receiver);
                    }

                    if ($receiver->hasInstanceProperty($name)->no()) {
                        return null;
                    }

                    return $receiver->getInstanceProperty($name, new OutOfClassScope())->getReadableType();
                }, report: false);

                if ($type === null) {
                    return null;
                }

                $types[] = $type;
            }
        }

        return $types === [] ? null : TypeCombinator::union(...$types);
    }
}
