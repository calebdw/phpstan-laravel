<?php

declare(strict_types=1);

namespace CalebDW\PhpstanLaravel\Support;

use Illuminate\Contracts\Database\Eloquent\Castable;
use Illuminate\Contracts\Database\Eloquent\CastsAttributes;
use Illuminate\Contracts\Database\Eloquent\CastsInboundAttributes;
use Illuminate\Database\Eloquent\Casts\AsArrayObject;
use Illuminate\Database\Eloquent\Casts\AsCollection;
use Illuminate\Database\Eloquent\Casts\AsEncryptedArrayObject;
use Illuminate\Database\Eloquent\Casts\AsEncryptedCollection;
use Illuminate\Database\Eloquent\Casts\AsEnumArrayObject;
use Illuminate\Database\Eloquent\Casts\AsEnumCollection;
use Illuminate\Database\Eloquent\Casts\AsStringable;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Support\Str;
use PHPStan\DependencyInjection\AutowiredService;
use PHPStan\Reflection\ClassReflection;
use PHPStan\Reflection\ReflectionProvider;
use PHPStan\Type\MixedType;
use PHPStan\Type\NeverType;
use PHPStan\Type\NullType;
use PHPStan\Type\ObjectType;
use PHPStan\Type\StringType;
use PHPStan\Type\Type;
use PHPStan\Type\TypeCombinator;

use function explode;
use function in_array;
use function str_contains;
use function str_starts_with;
use function strtolower;

#[AutowiredService]
final class ModelOriginalHelper
{
    private const array ENCODED = ['array', 'json', 'json:unicode', 'object', 'collection', 'hashed'];

    private const array SCALAR_CASTS = [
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
        'date',
        'datetime',
        'immutable_date',
        'immutable_datetime',
    ];

    private ObjectType $attributeType;

    public function __construct(
        private ModelPropertyHelper $modelPropertyHelper,
        private ModelCastHelper $modelCastHelper,
        private ModelHelper $modelHelper,
        private ReflectionProvider $reflectionProvider,
    ) {
        $this->attributeType = new ObjectType(Attribute::class);
    }

    public function defaultType(ClassReflection $class, string $column, Type $readableType, Type $default): Type
    {
        if ($this->hasMutator($class, $column, 'get')) {
            return $readableType;
        }

        $cast = $this->modelCastHelper->getCastForProperty($class, $column);

        if ($cast === null) {
            return in_array($column, $this->modelHelper->getModelInstance($class)?->getDates() ?? [], true)
                ? TypeCombinator::union(
                    TypeCombinator::removeNull($readableType),
                    $default->isNull()->no() ? new NeverType() : new NullType(),
                )
                : $default;
        }

        [$castName] = explode(':', $cast, 2);
        $castName   = strtolower($castName);

        if ($default->isNull()->yes()) {
            $primitive = in_array($castName, self::SCALAR_CASTS, true)
                || in_array($castName, ['array', 'json', 'object', 'collection', 'encrypted', 'hashed'], true);

            return $primitive ? new NullType() : new MixedType();
        }

        if (! in_array($castName, self::SCALAR_CASTS, true)) {
            return new MixedType();
        }

        $type = $this->modelCastHelper->getReadableType($cast, TypeCombinator::removeNull($default));

        return $default->isNull()->no() ? $type : TypeCombinator::addNull($type);
    }

    public function storedType(ClassReflection $class, string $column): Type|null
    {
        if ($this->hasMutator($class, $column, 'set')) {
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

        if (in_array($column, $this->modelHelper->getModelInstance($class)?->getDates() ?? [], true)) {
            return $columnType;
        }

        [$castName] = explode(':', $cast, 2);
        $type       = strtolower($castName);

        if (in_array($type, ['date', 'datetime', 'immutable_date', 'immutable_datetime'], true)) {
            return str_contains($cast, ':') ? null : $columnType;
        }

        if (in_array(strtolower($cast), self::ENCODED, true)) {
            return $columnType;
        }

        if (! $this->reflectionProvider->hasClass($castName)) {
            return null;
        }

        $castClass = $this->reflectionProvider->getClass($castName);

        if ($castClass->isEnum()) {
            return $columnType;
        }

        if (
            in_array($castClass->getName(), [
                AsArrayObject::class,
                AsCollection::class,
                AsEncryptedArrayObject::class,
                AsEncryptedCollection::class,
                AsEnumArrayObject::class,
                AsEnumCollection::class,
                AsStringable::class,
            ], true)
        ) {
            return TypeCombinator::union($columnType, new StringType(), new NullType());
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

            if (! $setType->isArray()->no()) {
                return null;
            }

            $types[] = $setType;
        }

        return $types === [] ? null : TypeCombinator::union($columnType, ...$types);
    }

    private function hasMutator(ClassReflection $class, string $column, string $kind): bool
    {
        if ($class->hasNativeMethod($kind . Str::studly($column) . 'Attribute')) {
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

        return ! $returnType->getTemplateType(Attribute::class, $kind === 'get' ? 'TGet' : 'TSet') instanceof NeverType;
    }
}
