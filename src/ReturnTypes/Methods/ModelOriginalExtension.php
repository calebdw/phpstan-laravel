<?php

declare(strict_types=1);

namespace CalebDW\PhpstanLaravel\ReturnTypes\Methods;

use CalebDW\PhpstanLaravel\Support\DynamicRelationHelper;
use CalebDW\PhpstanLaravel\Support\ModelCastHelper;
use CalebDW\PhpstanLaravel\Support\ModelHelper;
use CalebDW\PhpstanLaravel\Support\ModelPropertyHelper;
use CalebDW\PhpstanLaravel\Support\TypeHelper;
use Illuminate\Contracts\Database\Eloquent\Castable;
use Illuminate\Contracts\Database\Eloquent\CastsAttributes;
use Illuminate\Contracts\Database\Eloquent\CastsInboundAttributes;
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
use PHPStan\Reflection\ReflectionProvider;
use PHPStan\Type\DynamicMethodReturnTypeExtension;
use PHPStan\Type\NeverType;
use PHPStan\Type\NullType;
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
    /** Casts that setAttribute() encodes to a string. */
    private const array ENCODED = ['array', 'json', 'object', 'collection', 'hashed'];

    private ObjectType $relationType;

    private ObjectType $attributeType;

    public function __construct(
        private TypeHelper $typeHelper,
        private ModelPropertyHelper $modelPropertyHelper,
        private DynamicRelationHelper $dynamicRelationHelper,
        private ModelCastHelper $modelCastHelper,
        private ModelHelper $modelHelper,
        private ReflectionProvider $reflectionProvider,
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

        $name              = $methodReflection->getName();
        $types             = [];
        $returnsDefault    = false;
        $transformsDefault = false;
        $keys              = $this->typeHelper->constantStrings($key);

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

                if ($name !== 'getOriginal') {
                    $returnsDefault = true;

                    continue;
                }

                // Decided for each model and key, as a union can mix both.
                foreach ($classes as $class) {
                    if ($this->transformsValue($class, $column)) {
                        $transformsDefault = true;
                    } else {
                        $returnsDefault = true;
                    }
                }
            }
        }

        if ($types === []) {
            return null;
        }

        // The default is used when the original values do not hold the key.
        // getRawOriginal() returns it as it is. getOriginal() runs it through
        // the accessor or cast of the key, which gives the property type, or
        // null for a null default.
        $default = $methodCall->getArg('default', 1);

        if ($default !== null) {
            $defaultType = $this->typeHelper->valueOf($scope->getType($default->value), $scope);

            if ($returnsDefault) {
                $types[] = $defaultType;
            }

            if ($transformsDefault && ! $defaultType->isNull()->no()) {
                $types[] = new NullType();
            }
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

        // A native property such as $exists is not an attribute.
        foreach ($classes as $class) {
            if ($class->hasNativeProperty($column)) {
                return null;
            }
        }

        $property = $receiver->getInstanceProperty($column, $scope);

        return $property->isPublic() ? $property->getReadableType() : null;
    }

    /** @param list<ClassReflection> $classes */
    private function getRawOriginalType(array $classes, string $column): Type|null
    {
        $types = [];

        foreach ($classes as $class) {
            $type = $this->storedType($class, $column);

            if ($type === null) {
                return null;
            }

            $types[] = $type;
        }

        return TypeCombinator::union(...$types);
    }

    /**
     * A fetch fills the original values from the database, but a save copies
     * the attributes into them, so they also hold what was assigned. Only some
     * casts convert an assigned value in setAttribute(). A primitive cast, a
     * timestamp, a custom date format, a set mutator and a class cast whose
     * set() declares no type keep the assigned value, so the column type would
     * be a guess there. A column without a cast keeps the column type, as its
     * property does.
     */
    private function storedType(ClassReflection $class, string $column): Type|null
    {
        if ($this->hasSetMutator($class, $column)) {
            return null;
        }

        $columnType = $this->modelPropertyHelper->getRawColumnType($class, $column);

        if ($columnType === null) {
            return null;
        }

        $cast = $this->modelCastHelper->getCastForProperty($class, $column);

        if ($cast === null || str_starts_with($cast, 'encrypted')) {
            return $columnType;
        }

        // A date column converts whatever its cast says, as setAttribute() checks the dates first.
        if (in_array($column, $this->modelHelper->getModelInstance($class)?->getDates() ?? [], true)) {
            return $columnType;
        }

        [$castName] = explode(':', $cast, 2);
        $type       = strtolower($castName);

        if (in_array($type, ['date', 'datetime', 'immutable_date', 'immutable_datetime'], true)) {
            return str_contains($cast, ':') ? null : $columnType;
        }

        if (in_array($type, self::ENCODED, true)) {
            return $columnType;
        }

        if (! $this->reflectionProvider->hasClass($castName)) {
            return null;
        }

        $castClass = $this->reflectionProvider->getClass($castName);

        // An enum stores its value, and the framework's own class casts store JSON or a string.
        if ($castClass->isEnum() || str_starts_with($castClass->getName(), 'Illuminate\\Database\\Eloquent\\Casts\\')) {
            return $columnType;
        }

        $casters = [$castClass];

        if ($castClass->is(Castable::class)) {
            $casters = $castClass->getNativeMethod('castUsing')->getVariants()[0]->getReturnType()->getObjectClassReflections();
        }

        $types = [];

        foreach ($casters as $caster) {
            if ((! $caster->is(CastsAttributes::class) && ! $caster->is(CastsInboundAttributes::class)) || ! $caster->hasNativeMethod('set')) {
                return null;
            }

            $setType = $caster->getNativeMethod('set')->getVariants()[0]->getReturnType();

            // An array return sets several attributes, and an untyped set() can return the value as it was assigned.
            if (! $setType->isArray()->no()) {
                return null;
            }

            $types[] = $setType;
        }

        // A fetch still reads the column value.
        return $types === [] ? null : TypeCombinator::union($columnType, ...$types);
    }

    /** Whether getOriginal() runs a value of the key through an accessor or a cast. */
    private function transformsValue(ClassReflection $class, string $column): bool
    {
        if ($class->hasNativeMethod('get' . Str::studly($column) . 'Attribute')) {
            return true;
        }

        $camelCase = Str::camel($column);

        if ($class->hasNativeMethod($camelCase)) {
            $returnType = $class->getNativeMethod($camelCase)->getVariants()[0]->getReturnType();

            if (
                $this->attributeType->isSuperTypeOf($returnType)->yes()
                && ! $returnType->getTemplateType(Attribute::class, 'TGet') instanceof NeverType
            ) {
                return true;
            }
        }

        if ($this->modelCastHelper->getCastForProperty($class, $column) !== null) {
            return true;
        }

        return in_array($column, $this->modelHelper->getModelInstance($class)?->getDates() ?? [], true);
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
