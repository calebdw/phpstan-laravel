<?php

declare(strict_types=1);

namespace CalebDW\PhpstanLaravel\ReturnTypes\Methods;

use CalebDW\PhpstanLaravel\Support\DynamicRelationHelper;
use CalebDW\PhpstanLaravel\Support\ModelCastHelper;
use CalebDW\PhpstanLaravel\Support\ModelHelper;
use CalebDW\PhpstanLaravel\Support\ModelPropertyHelper;
use CalebDW\PhpstanLaravel\Support\TypeHelper;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\Relation;
use Illuminate\Support\Str;
use PhpParser\Node\Expr\MethodCall;
use PHPStan\Analyser\Scope;
use PHPStan\DependencyInjection\AutowiredService;
use PHPStan\Reflection\ClassReflection;
use PHPStan\Reflection\MethodReflection;
use PHPStan\Reflection\ParametersAcceptorSelector;
use PHPStan\Type\DynamicMethodReturnTypeExtension;
use PHPStan\Type\NeverType;
use PHPStan\Type\ObjectType;
use PHPStan\Type\Type;
use PHPStan\Type\TypeCombinator;
use PHPStan\Type\TypeUtils;

use function explode;
use function in_array;
use function str_contains;
use function str_starts_with;
use function strtolower;

/**
 * Resolves getOriginal() and getRawOriginal() with a constant key.
 *
 * getOriginal() runs the stored value through the model's accessors and
 * casts, so it reads like the property. getRawOriginal() returns the stored
 * value as it is, so it reads like the column.
 */
#[AutowiredService]
final class ModelOriginalExtension implements DynamicMethodReturnTypeExtension
{
    /** Casts that setAttribute() does not convert. */
    private const array STORED_AS_ASSIGNED = [
        'int',
        'integer',
        'real',
        'float',
        'double',
        'decimal',
        'string',
        'bool',
        'boolean',
        'timestamp',
    ];

    private ObjectType $relationType;

    private ObjectType $attributeType;

    public function __construct(
        private TypeHelper $typeHelper,
        private ModelPropertyHelper $modelPropertyHelper,
        private DynamicRelationHelper $dynamicRelationHelper,
        private ModelCastHelper $modelCastHelper,
        private ModelHelper $modelHelper,
    ) {
        $this->relationType  = new ObjectType(Relation::class);
        $this->attributeType = new ObjectType(Attribute::class);
    }

    public function getClass(): string
    {
        return Model::class;
    }

    public function isMethodSupported(MethodReflection $methodReflection): bool
    {
        return in_array($methodReflection->getName(), ['getOriginal', 'getRawOriginal'], true);
    }

    public function getTypeFromMethodCall(MethodReflection $methodReflection, MethodCall $methodCall, Scope $scope): Type|null
    {
        $argument = $methodCall->getArg('key', 0);

        if ($argument === null) {
            return null;
        }

        $key = $scope->getType($argument->value);

        if (! $key->isString()->yes() || ! $key->isConstantScalarValue()->yes()) {
            return null;
        }

        $name  = $methodReflection->getName();
        $types = [];
        $keys  = $this->typeHelper->constantStrings($key);

        foreach (TypeUtils::flattenTypes($scope->getType($methodCall->var)) as $receiver) {
            if (! $receiver->hasMethod($name)->yes()) {
                return null;
            }

            $method = $receiver->getMethod($name, $scope);

            if ($method->getDeclaringClass()->getName() !== Model::class) {
                $types[] = ParametersAcceptorSelector::selectFromArgs(
                    $scope,
                    $methodCall->getArgs(),
                    $method->getVariants(),
                    $method->getNamedArgumentsVariants(),
                )->getReturnType();

                continue;
            }

            $classes = $receiver->getObjectClassReflections();

            if ($classes === []) {
                return null;
            }

            foreach ($keys as $column) {
                // Both read the whole array for '' and '0', and Arr::get() reads a dotted key as a path.
                if ($column === '' || $column === '0' || str_contains($column, '.')) {
                    return null;
                }

                $type = $name === 'getOriginal'
                    ? $this->getOriginalType($receiver, $classes, $column, $scope)
                    : $this->getRawOriginalType($classes, $column);

                if ($type === null) {
                    return null;
                }

                $types[] = $type;
            }
        }

        if ($types === []) {
            return null;
        }

        // The default is returned when the original values do not hold the key.
        $default = $methodCall->getArg('default', 1);

        if ($default !== null) {
            $types[] = $this->typeHelper->valueOf($scope->getType($default->value), $scope);
        }

        return TypeCombinator::union(...$types);
    }

    /** @param list<ClassReflection> $classes */
    private function getOriginalType(Type $receiver, array $classes, string $column, Scope $scope): Type|null
    {
        // The original values hold no relations, so a relation name only reads the default.
        foreach ($classes as $class) {
            if ($this->isRelation($class, $column)) {
                return null;
            }
        }

        if (! $receiver->hasInstanceProperty($column)->yes()) {
            return null;
        }

        $property = $receiver->getInstanceProperty($column, $scope);

        return $property->isPublic() ? $property->getReadableType() : null;
    }

    /** @param list<ClassReflection> $classes */
    private function getRawOriginalType(array $classes, string $column): Type|null
    {
        $types = [];

        foreach ($classes as $class) {
            if (! $this->storesConvertedValue($class, $column)) {
                return null;
            }

            $type = $this->modelPropertyHelper->getRawColumnType($class, $column);

            if ($type === null) {
                return null;
            }

            $types[] = $type;
        }

        return TypeCombinator::union(...$types);
    }

    /**
     * The original values are a copy of the attributes, and setAttribute()
     * converts a value only for some casts. A primitive cast, a timestamp, a
     * custom date format and a set mutator store whatever was assigned, so the
     * column type would be a guess there. An uncast column keeps the column
     * type, as its property does.
     */
    private function storesConvertedValue(ClassReflection $class, string $column): bool
    {
        if ($this->hasSetMutator($class, $column)) {
            return false;
        }

        $cast = $this->modelCastHelper->getCastForProperty($class, $column);

        if ($cast === null || str_starts_with($cast, 'encrypted')) {
            return true;
        }

        // A date column converts whatever its cast says, as setAttribute() checks the dates first.
        if (in_array($column, $this->modelHelper->getModelInstance($class)?->getDates() ?? [], true)) {
            return true;
        }

        $type = strtolower(explode(':', $cast, 2)[0]);

        if (in_array($type, ['date', 'datetime', 'immutable_date', 'immutable_datetime'], true)) {
            return ! str_contains($cast, ':');
        }

        return ! in_array($type, self::STORED_AS_ASSIGNED, true);
    }

    private function hasSetMutator(ClassReflection $class, string $column): bool
    {
        if ($class->hasNativeMethod('set' . Str::studly($column) . 'Attribute')) {
            return true;
        }

        $camelCase = Str::camel($column);

        if (! $class->hasNativeMethod($camelCase)) {
            return false;
        }

        $returnType = $class->getNativeMethod($camelCase)->getVariants()[0]->getReturnType();

        if (! $this->attributeType->isSuperTypeOf($returnType)->yes()) {
            return false;
        }

        $setType = $returnType->getTemplateType(Attribute::class, 'TSet');

        return ! $setType instanceof NeverType;
    }

    private function isRelation(ClassReflection $class, string $name): bool
    {
        if ($class->hasNativeMethod($name)) {
            $returnType = $class->getNativeMethod($name)->getVariants()[0]->getReturnType();

            return ! $this->relationType->isSuperTypeOf($returnType)->no();
        }

        return $this->dynamicRelationHelper->hasRelation($class, $name);
    }
}
