<?php

declare(strict_types=1);

namespace CalebDW\PhpstanLaravel\Support;

use CalebDW\PhpstanLaravel\Reflection\ModelPropertyReflection;
use CalebDW\PhpstanLaravel\Schema\Column;
use CalebDW\PhpstanLaravel\Schema\ModelSchema;
use CalebDW\PhpstanLaravel\Schema\SchemaDependencyTracker;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;
use PHPStan\Analyser\Scope;
use PHPStan\DependencyInjection\AutowiredService;
use PHPStan\PhpDoc\TypeStringResolver;
use PHPStan\Reflection\ClassReflection;
use PHPStan\Type\BenevolentUnionType;
use PHPStan\Type\Constant\ConstantStringType;
use PHPStan\Type\IntegerType;
use PHPStan\Type\MixedType;
use PHPStan\Type\NeverType;
use PHPStan\Type\ObjectType;
use PHPStan\Type\StringType;
use PHPStan\Type\Type;
use PHPStan\Type\TypeCombinator;
use PHPStan\Type\TypeTraverser;
use PHPStan\Type\TypeUtils;
use PHPStan\Type\UnionType;

use function array_keys;
use function array_map;
use function assert;
use function in_array;
use function method_exists;
use function str_starts_with;
use function strlen;
use function substr;

#[AutowiredService]
final class ModelPropertyHelper
{
    /** @var array<string, ModelPropertyReflection|false> */
    private array $accessors = [];

    /** @var array<string, ModelPropertyReflection|false> */
    private array $databaseProperties = [];

    private ObjectType $attributeType;

    public function __construct(
        private TypeStringResolver $stringResolver,
        private ModelSchema $modelSchema,
        private ModelCastHelper $modelCastHelper,
        private DateHelper $dateHelper,
        private ModelHelper $modelHelper,
        private ReflectionHelper $reflectionHelper,
        private SchemaDependencyTracker $schemaDependencyTracker,
    ) {
        $this->attributeType = new ObjectType(Attribute::class);
    }

    /**
     * Determine if the model has a database property.
     */
    public function hasDatabaseProperty(ClassReflection $classReflection, string $propertyName): bool
    {
        if (! $classReflection->is(Model::class) || $classReflection->isAbstract()) {
            return false;
        }

        // Also when the answer is no: a migration can make the column appear.
        $this->schemaDependencyTracker->trackModel($classReflection);

        $cacheKey = $classReflection->getCacheKey() . '-' . $propertyName;

        return ($this->databaseProperties[$cacheKey] ??= $this->resolveDatabaseProperty($classReflection, $propertyName)) !== false;
    }

    public function getDatabaseProperty(ClassReflection $classReflection, string $propertyName): ModelPropertyReflection
    {
        $property = $this->databaseProperties[$classReflection->getCacheKey() . '-' . $propertyName];
        assert($property !== false);

        return $property;
    }

    /** @return list<string> */
    public function getDatabasePropertyNames(ClassReflection $classReflection): array
    {
        $this->schemaDependencyTracker->trackModel($classReflection);

        $model = $this->modelHelper->getModelInstance($classReflection);

        if ($model === null || ! $this->modelSchema->hasModelTable($model)) {
            return [];
        }

        return array_keys($this->modelSchema->getModelTable($model)->columns);
    }

    private function resolveDatabaseProperty(ClassReflection $classReflection, string $propertyName): ModelPropertyReflection|false
    {
        if ($this->reflectionHelper->hasPropertyTag($classReflection, $propertyName)) {
            return false;
        }

        $modelInstance = $this->modelHelper->getModelInstance($classReflection);

        if ($modelInstance === null) {
            return false;
        }

        if (! $this->modelSchema->hasModelColumn($modelInstance, $propertyName)) {
            // The key is always there, even when no migration declares it.
            if ($propertyName !== $modelInstance->getKeyName()) {
                return false;
            }

            $keyType = $this->stringResolver->resolve($modelInstance->getKeyType());

            return new ModelPropertyReflection($classReflection, $keyType, $keyType);
        }

        $column = $this->modelSchema->getModelColumn($modelInstance, $propertyName);
        $cast   = $this->modelCastHelper->getCastForProperty($classReflection, $propertyName);

        if ($cast !== null) {
            $readableType = $this->modelCastHelper->getReadableType(
                $cast,
                $this->stringResolver->resolve($column->readableType),
            );
            $writableType = $this->modelCastHelper->getWriteableType(
                $cast,
                $this->stringResolver->resolve($column->writeableType),
            );
        } elseif ($this->hasDate($modelInstance, $propertyName)) {
            $readableType = $writableType = $this->dateHelper->getType();
        } elseif (in_array($column->readableType, ['enum', 'set'], true)) {
            $readableType = $writableType = $this->optionsType($column);
        } else {
            $readableType = $this->stringResolver->resolve($column->readableType);
            $writableType = $this->stringResolver->resolve($column->writeableType);
        }

        if ($this->hasDate($modelInstance, $propertyName)) {
            $writableType = $this->modelCastHelper->getDateWritableType();
        }

        if ($column->nullable) {
            $readableType = TypeCombinator::addNull($readableType);
            $writableType = TypeCombinator::addNull($writableType);
        }

        return new ModelPropertyReflection($classReflection, $readableType, $writableType);
    }

    /**
     * Resolves what an aggregate reads from a column, before any cast runs.
     * Null when the column is unknown or its type is.
     */
    public function getAggregateType(ClassReflection $classReflection, string $columnName): Type|null
    {
        $type = $this->getRawColumnType($classReflection, $columnName);

        return $type === null ? null : TypeTraverser::map(
            TypeCombinator::removeNull($type),
            static fn ($t, $traverse) => $t->isBoolean()->yes() ? new IntegerType() : $traverse($t),
        );
    }

    public function getColumnKeyType(Type $models, Type $columns, Scope $scope): Type
    {
        if ($columns->isNull()->yes()) {
            return new IntegerType();
        }

        $types   = $columns->isNull()->maybe() ? [new IntegerType()] : [];
        $columns = TypeCombinator::removeNull($columns);
        $unknown = new BenevolentUnionType([new IntegerType(), new StringType()]);

        if (! $columns->isString()->yes() || ! $columns->isConstantScalarValue()->yes()) {
            return $unknown;
        }

        foreach (TypeUtils::flattenTypes($models) as $model) {
            $classes = $model->getObjectClassReflections();

            if ($classes === []) {
                return $unknown;
            }

            foreach ($classes as $class) {
                foreach ($columns->getConstantStrings() as $column) {
                    $type = $this->getRawColumnType($class, $column->getValue());

                    if ($type === null) {
                        return $unknown;
                    }

                    $types[] = $this->resolveKeyType($class, $column->getValue(), $type, $scope);
                }
            }
        }

        return $types === [] ? $unknown : TypeCombinator::union(...$types);
    }

    /**
     * A `@property` annotation replaces the inferred type of a column, so it
     * describes the key too, unless it describes what a cast or an accessor
     * returns. Laravel applies neither to a key.
     */
    private function resolveKeyType(ClassReflection $class, string $columnName, Type $columnType, Scope $scope): Type
    {
        $rawType    = $columnType->toArrayKey();
        $columnName = $this->withoutTablePrefix($class, $columnName);

        if (! $this->reflectionHelper->hasPropertyTag($class, $columnName)) {
            return $rawType;
        }

        $declaredType = $class->getInstanceProperty($columnName, $scope)->getReadableType();
        $arrayKey     = new UnionType([new IntegerType(), new StringType()]);

        if (! $arrayKey->isSuperTypeOf(TypeCombinator::removeNull($declaredType))->yes()) {
            return $rawType;
        }

        // The annotation may only allow null for a model that is not saved yet.
        if (! TypeCombinator::containsNull($columnType)) {
            $declaredType = TypeCombinator::removeNull($declaredType);
        }

        $declaredType = $declaredType->toArrayKey();
        $accepts      = $declaredType->isSuperTypeOf($rawType);

        // A type that covers every raw value holds whatever a cast does.
        if ($accepts->yes()) {
            return $declaredType;
        }

        $isRaw = $this->modelCastHelper->getCastForProperty($class, $columnName) === null
            && ! $this->hasAccessor($class, $columnName);

        return $isRaw && $accepts->maybe() ? $declaredType : $rawType;
    }

    private function withoutTablePrefix(ClassReflection $class, string $columnName): string
    {
        $prefix = $this->modelHelper->getModelInstance($class)?->getTable() . '.';

        return str_starts_with($columnName, $prefix) ? substr($columnName, strlen($prefix)) : $columnName;
    }

    public function getReadableColumnType(Type $models, Type $columns, Scope $scope): Type|null
    {
        if (! $columns->isString()->yes() || ! $columns->isConstantScalarValue()->yes()) {
            return null;
        }

        $types = [];

        foreach ($columns->getConstantStrings() as $column) {
            $name = $column->getValue();

            if (! $models->hasInstanceProperty($name)->yes()) {
                return null;
            }

            $types[] = $models->getInstanceProperty($name, $scope)->getReadableType();
        }

        return $types === [] ? null : TypeCombinator::union(...$types);
    }

    public function getRawColumnType(ClassReflection $classReflection, string $columnName): Type|null
    {
        if (! $classReflection->is(Model::class) || $classReflection->isAbstract()) {
            return null;
        }

        $this->schemaDependencyTracker->trackModel($classReflection);

        $modelInstance = $this->modelHelper->getModelInstance($classReflection);

        if ($modelInstance === null) {
            return null;
        }

        $columnName = $this->withoutTablePrefix($classReflection, $columnName);

        if (! $this->modelSchema->hasModelColumn($modelInstance, $columnName)) {
            return null;
        }

        $column = $this->modelSchema->getModelColumn($modelInstance, $columnName);

        $type = match ($column->readableType) {
            'mixed' => null,
            'enum' => $this->optionsType($column),
            // A set can hold several options at once, as in 'a,b'.
            'set' => new StringType(),
            'bool' => $this->stringResolver->resolve('bool|int'),
            // The schema normalizes floating-point and decimal types to float; PDO may return floats, integers, or numeric strings.
            'float' => $this->stringResolver->resolve('float|int|numeric-string'),
            default => $this->stringResolver->resolve($column->readableType),
        };

        return $type !== null && $column->nullable ? TypeCombinator::addNull($type) : $type;
    }

    private function optionsType(Column $column): Type
    {
        if ($column->options === null || $column->options === []) {
            return new StringType();
        }

        return TypeCombinator::union(...array_map(
            static fn ($option) => new ConstantStringType($option),
            $column->options,
        ));
    }

    /** Determine if the model has a property accessor. */
    public function hasAccessor(ClassReflection $classReflection, string $propertyName): bool
    {
        if (! $classReflection->is(Model::class)) {
            return false;
        }

        $cacheKey = $classReflection->getCacheKey() . '-' . $propertyName;

        return ($this->accessors[$cacheKey] ??= $this->resolveAccessor($classReflection, $propertyName)) !== false;
    }

    public function getAccessor(ClassReflection $classReflection, string $propertyName): ModelPropertyReflection
    {
        $property = $this->accessors[$classReflection->getCacheKey() . '-' . $propertyName];
        assert($property !== false);

        return $property;
    }

    private function resolveAccessor(ClassReflection $classReflection, string $propertyName): ModelPropertyReflection|false
    {
        $camelCase = Str::camel($propertyName);

        // Mirrors getAccessor(): an unusable camel case method is not an
        // answer on its own, as the legacy accessor may still be there.
        if ($classReflection->hasNativeMethod($camelCase)) {
            $methodReflection = $classReflection->getNativeMethod($camelCase);

            if (! $methodReflection->isPublic() && ! $methodReflection->isPrivate()) {
                $returnType = $methodReflection->getVariants()[0]->getReturnType();

                if ($this->attributeType->isSuperTypeOf($returnType)->yes()) {
                    return new ModelPropertyReflection(
                        $classReflection,
                        $this->resolveReadableType(
                            $returnType->getTemplateType(Attribute::class, 'TGet'),
                            $classReflection,
                            $propertyName,
                        ),
                        $this->resolveWritableType(
                            $returnType->getTemplateType(Attribute::class, 'TSet'),
                            $classReflection,
                            $propertyName,
                        ),
                    );
                }
            }
        }

        $methodName = 'get' . Str::studly($propertyName) . 'Attribute';

        if (! $classReflection->hasNativeMethod($methodName)) {
            return false;
        }

        $returnType = $classReflection->getNativeMethod($methodName)->getVariants()[0]->getReturnType();

        return new ModelPropertyReflection($classReflection, $returnType, $returnType);
    }

    /**
     * A mutator declared with Attribute::set() leaves TGet as never, but
     * Laravel still hands back the underlying attribute on read. never is a
     * subtype of everything, so it silently absorbs any misuse of the value;
     * defer to the column instead.
     */
    private function resolveReadableType(Type $readableType, ClassReflection $classReflection, string $propertyName): Type
    {
        if (! $readableType instanceof NeverType) {
            return $readableType;
        }

        if (! $this->hasDatabaseProperty($classReflection, $propertyName)) {
            return new MixedType();
        }

        return $this->getDatabaseProperty($classReflection, $propertyName)->getReadableType();
    }

    /**
     * An accessor declared with Attribute::get() leaves TSet as never, but
     * Laravel still stores a raw assignment on a database-backed attribute.
     * Computed properties (no column) stay never so writes are rejected.
     */
    private function resolveWritableType(Type $writableType, ClassReflection $classReflection, string $propertyName): Type
    {
        if (! $writableType instanceof NeverType) {
            return $writableType;
        }

        if (! $this->hasDatabaseProperty($classReflection, $propertyName)) {
            return $writableType;
        }

        return $this->getDatabaseProperty($classReflection, $propertyName)->getWritableType();
    }

    private function hasDate(Model $modelInstance, string $propertyName): bool
    {
        $dates = $modelInstance->getDates();

        // In order to support SoftDeletes
        if (method_exists($modelInstance, 'getDeletedAtColumn')) {
            $dates[] = $modelInstance->getDeletedAtColumn();
        }

        return in_array($propertyName, $dates, true);
    }
}
