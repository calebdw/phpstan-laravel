<?php

declare(strict_types=1);

namespace CalebDW\PhpstanLaravel\Support;

use Composer\InstalledVersions;
use Illuminate\Database\Eloquent\Attributes\CollectedBy;
use Illuminate\Database\Eloquent\Collection as EloquentCollection;
use Illuminate\Database\Eloquent\HasCollection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Collection;
use Illuminate\Support\Enumerable;
use Iterator;
use IteratorAggregate;
use PHPStan\Analyser\OutOfClassScope;
use PHPStan\DependencyInjection\AutowiredService;
use PHPStan\Reflection\ClassReflection;
use PHPStan\Reflection\ReflectionProvider;
use PHPStan\Type\BenevolentUnionType;
use PHPStan\Type\Generic\GenericObjectType;
use PHPStan\Type\Generic\GenericStaticType;
use PHPStan\Type\Generic\TemplateType;
use PHPStan\Type\IntegerType;
use PHPStan\Type\IntersectionType;
use PHPStan\Type\MixedType;
use PHPStan\Type\ObjectType;
use PHPStan\Type\StaticType;
use PHPStan\Type\StringType;
use PHPStan\Type\Type;
use PHPStan\Type\TypeCombinator;
use PHPStan\Type\TypeTraverser;
use PHPStan\Type\TypeUtils;
use PHPStan\Type\UnionType;
use Traversable;

use function array_filter;
use function array_key_exists;
use function array_map;
use function array_unique;
use function array_values;
use function collect;
use function count;
use function in_array;
use function version_compare;

#[AutowiredService]
final class CollectionHelper
{
    public const int MAX_NESTING = 16;

    /** @var array<string, Type|null> */
    private array $originalCollectionTypes = [];

    /** @var array<string, Type|null> */
    private array $collectionTypes = [];

    public function __construct(
        private ReflectionProvider $reflectionProvider,
        private ReflectionHelper $reflectionHelper,
    ) {
    }

    /**
     * A collection of this type, one generic per receiver class.
     *
     * A union of collection classes becomes a union of results. Taking [0]
     * would keep only the first class.
     */
    public function of(Type $calledOn, Type $keyType, Type $valueType): Type
    {
        $types = [];

        foreach (TypeUtils::flattenTypes($calledOn) as $member) {
            foreach ($member->getObjectClassReflections() as $reflection) {
                $types[] = $this->genericFor(
                    $reflection,
                    $keyType,
                    $valueType,
                    $reflection->getActiveTemplateTypeMap()->getTypes(),
                    $member instanceof StaticType ? $member : null,
                );
            }
        }

        return $types === [] ? $this->generic(Collection::class, $keyType, $valueType) : TypeCombinator::union(...$types);
    }

    /**
     * The class toBase() returns on this collection, with the given templates.
     *
     * Support Collection's toBase() is `new self()`, so subclasses that do not
     * override it still become a support collection. A custom toBase() is
     * honoured. Types without toBase() (LazyCollection) keep their class.
     */
    public function toBase(Type $calledOn, Type $keyType, Type $valueType): Type
    {
        $reflections = $calledOn->getObjectClassReflections();

        if ($reflections === []) {
            return $this->generic(Collection::class, $keyType, $valueType);
        }

        return TypeCombinator::union(...array_map(
            fn ($r) => $this->toBaseFor($r, $keyType, $valueType),
            $reflections,
        ));
    }

    /** @param list<string> $classes */
    public function ofClasses(array $classes, Type $keyType, Type $valueType): Type
    {
        $classes = array_values(array_unique($classes));

        if ($classes === []) {
            return $this->generic(Collection::class, $keyType, $valueType);
        }

        return TypeCombinator::union(...array_map(
            fn (string $c) => $this->generic($c, $keyType, $valueType),
            $classes,
        ));
    }

    private function toBaseFor(ClassReflection $reflection, Type $keyType, Type $valueType): Type
    {
        if (! $reflection->hasMethod('toBase')) {
            return $this->generic($reflection->getName(), $keyType, $valueType);
        }

        $classes = $reflection->getMethod('toBase', new OutOfClassScope())
            ->getVariants()[0]
            ->getReturnType()
            ->getObjectClassNames();

        return $this->ofClasses(
            $classes === [] ? [$reflection->getName()] : $classes,
            $keyType,
            $valueType,
        );
    }

    public function generic(string $className, Type $keyType, Type $valueType): Type
    {
        if (! $this->reflectionProvider->hasClass($className)) {
            return new GenericObjectType(Collection::class, [$keyType, $valueType]);
        }

        return $this->genericFor($this->reflectionProvider->getClass($className), $keyType, $valueType);
    }

    /** @param array<string, Type> $originalTypes */
    private function genericFor(
        ClassReflection $reflection,
        Type $keyType,
        Type $valueType,
        array $originalTypes = [],
        StaticType|null $static = null,
    ): Type {
        $className = $reflection->getName();

        if (! $reflection->isGeneric()) {
            $parent = $this->genericParent($reflection);

            if ($parent !== null && ! $this->holds($reflection, $valueType)) {
                return $this->genericFor($parent, $keyType, $valueType, $parent->getActiveTemplateTypeMap()->getTypes());
            }

            return $static === null ? new ObjectType($className) : new StaticType($reflection);
        }

        $templates = $this->reflectionProvider->getClass($className)->getTemplateTypeMap()->getTypes();
        $generic   = new GenericObjectType($className, array_values($templates));
        $inferred  = $this->inferCollectionTemplates($generic, $keyType, $valueType);
        $types     = [];

        foreach ($templates as $name => $template) {
            $types[] = $inferred[$name]
                ?? $originalTypes[$name]
                ?? ($template instanceof TemplateType ? $template->getDefault() ?? $template->getBound() : $template);
        }

        return $static === null
            ? new GenericObjectType($className, $types)
            : new GenericStaticType($reflection, $types, $static->getSubtractedType(), []);
    }

    private function genericParent(ClassReflection $reflection): ClassReflection|null
    {
        return collect($reflection->getParents())->first(static fn ($p) => $p->isGeneric());
    }

    /**
     * Whether the class can describe a collection of these values.
     *
     * Users extends Collection<int, User> stays the class at runtime when
     * pluck() fills it with strings, but its type would still promise users.
     */
    private function holds(ClassReflection $reflection, Type $valueType): bool
    {
        $own = $reflection->getAncestorWithClassName(Enumerable::class)?->getActiveTemplateTypeMap()->getType('TValue');

        return $own === null || $own->isSuperTypeOf($valueType)->yes();
    }

    /** @return array<string, Type> */
    private function inferCollectionTemplates(Type $collection, Type $keyType, Type $valueType): array
    {
        $inferred = [];

        foreach (
            [
                [$collection->getIterableKeyType(), $keyType],
                [$collection->getIterableValueType(), $valueType],
            ] as [$pattern, $received]
        ) {
            $types = $pattern instanceof TemplateType
                ? [$pattern->getName() => $received]
                : $pattern->inferTemplateTypes($received)->getTypes();

            foreach ($types as $template => $type) {
                $inferred[$template] = isset($inferred[$template])
                    ? TypeCombinator::union($inferred[$template], $type)
                    : $type;
            }
        }

        return $inferred;
    }

    public function flattenValue(Type $type, float $depth): Type
    {
        if ($depth <= 0) {
            return $type;
        }

        $parts = [];

        foreach ($type instanceof UnionType ? $type->getTypes() : [$type] as $member) {
            if (! $this->isNested($member)) {
                $parts[] = $member;

                continue;
            }

            $inner = $member->getIterableValueType();

            $parts[] = $depth === 1.0
                ? $inner
                : $this->flattenValue($inner, $depth - 1);
        }

        return TypeCombinator::union(...$parts);
    }

    public function dottedLeaves(Type $type, float $depth): Type
    {
        if ($depth <= 0) {
            return $type;
        }

        $parts = [];

        foreach ($type instanceof UnionType ? $type->getTypes() : [$type] as $member) {
            if ($member->isArray()->no()) {
                $parts[] = $member;

                continue;
            }

            $inner = $member->getIterableValueType();

            $parts[] = $depth === 1.0
                ? $inner
                : $this->dottedLeaves($inner, $depth - 1);
        }

        return TypeCombinator::union(...$parts);
    }

    private function isNested(Type $type): bool
    {
        return $type->isArray()->yes()
            || (new ObjectType(Enumerable::class))->isSuperTypeOf($type)->yes();
    }

    public function determineGenericCollectionTypeFromType(Type $type): Type|null
    {
        $classReflections = $type->getObjectClassReflections();

        if ($classReflections !== []) {
            if ((new ObjectType(Enumerable::class))->isSuperTypeOf($type)->yes()) {
                $types = array_filter(array_map(
                    fn ($reflection) => $this->getTypeFromEloquentCollection($reflection),
                    $classReflections,
                ));

                return $types === [] ? null : TypeCombinator::union(...$types);
            }

            if (
                (new ObjectType(Traversable::class))->isSuperTypeOf($type)->yes()
                || (new ObjectType(IteratorAggregate::class))->isSuperTypeOf($type)->yes()
                || (new ObjectType(Iterator::class))->isSuperTypeOf($type)->yes()
            ) {
                return TypeCombinator::union(...array_map(
                    fn ($reflection) => $this->getTypeFromIterator($reflection),
                    $classReflections,
                ));
            }
        }

        if (! $type->isArray()->yes()) {
            return new GenericObjectType(Collection::class, [$type->toArray()->getIterableKeyType(), $type->toArray()->getIterableValueType()]);
        }

        if ($type->isIterableAtLeastOnce()->no()) {
            return new GenericObjectType(Collection::class, [new BenevolentUnionType([new IntegerType(), new StringType()]), new MixedType()]);
        }

        return null;
    }

    public function determineOriginalCollectionType(string $modelClassName): Type|null
    {
        if (array_key_exists($modelClassName, $this->originalCollectionTypes)) {
            return $this->originalCollectionTypes[$modelClassName];
        }

        return $this->originalCollectionTypes[$modelClassName] = $this->resolveOriginalCollectionType($modelClassName);
    }

    private function resolveOriginalCollectionType(string $modelClassName): Type|null
    {
        if (! $this->reflectionProvider->hasClass($modelClassName)) {
            return null;
        }

        $modelReflection = $this->reflectionProvider->getClass($modelClassName);

        if (! $modelReflection->is(Model::class)) {
            return null;
        }

        if (! $modelReflection->hasNativeMethod('newCollection')) {
            return $this->generic(EloquentCollection::class, new IntegerType(), new ObjectType($modelClassName));
        }

        $method = $modelReflection->getNativeMethod('newCollection');

        $declaringClass = $modelReflection->getNativeReflection()
            ->getMethod('newCollection')
            ->getDeclaringClass()
            ->getName();

        if (
            $declaringClass !== Model::class
            && $modelReflection->getNativeReflection()->getMethod('newCollection')->getFileName() !== $this->reflectionProvider->getClass(HasCollection::class)->getFileName()
        ) {
            return $method->getVariants()[0]->getReturnType();
        }

        $laravelVersion  = InstalledVersions::getVersion('laravel/framework')
            ?? InstalledVersions::getVersion('illuminate/database')
            ?? '0';
        $collectionClass = $this->reflectionHelper->attributeClassName(
            $modelReflection,
            CollectedBy::class,
            inherited: version_compare($laravelVersion, '13.0.0.0', '>='),
            traits: false,
        );

        if ($collectionClass !== null) {
            return new ObjectType($collectionClass);
        }

        $collectionClass = $this->reflectionHelper->classStringPropertyDefault($modelReflection, 'collectionClass');

        return $collectionClass === null
            ? $method->getVariants()[0]->getReturnType()
            : new ObjectType($collectionClass);
    }

    public function determineCollectionTypeFromModels(Type $modelType, Type|null $keyType = null): Type|null
    {
        $types = [];

        foreach (TypeUtils::flattenTypes($modelType) as $type) {
            foreach ($type->getObjectClassNames() as $className) {
                if (! $this->reflectionProvider->hasClass($className)) {
                    continue;
                }

                if (! $this->reflectionProvider->getClass($className)->is(Model::class)) {
                    continue;
                }

                $types[] = $this->determineCollectionType($className, $type, $keyType);
            }
        }

        $types = array_filter($types);

        return $types === [] ? null : TypeCombinator::union(...$types);
    }

    public function determineCollectionType(string $modelClassName, Type|null $modelType = null, Type|null $keyType = null): Type|null
    {
        if ($modelType === null) {
            if (array_key_exists($modelClassName, $this->collectionTypes)) {
                return $this->collectionTypes[$modelClassName];
            }

            return $this->collectionTypes[$modelClassName] = $this->resolveCollectionType($modelClassName, new ObjectType($modelClassName));
        }

        return $this->resolveCollectionType($modelClassName, $modelType, $keyType);
    }

    private function resolveCollectionType(string $modelClassName, Type $modelType, Type|null $keyType = null): Type|null
    {
        $collectionType = $this->determineOriginalCollectionType($modelClassName);

        if ($collectionType === null) {
            return null;
        }

        return TypeTraverser::map($collectionType, function (Type $type, callable $traverse) use ($keyType, $modelType): Type {
            if ($type instanceof StaticType) {
                return $modelType;
            }

            if ($type instanceof UnionType || $type instanceof IntersectionType) {
                return $traverse($type);
            }

            $classReflections = $type->getObjectClassReflections();

            if (count($classReflections) !== 1) {
                return $type;
            }

            $classReflection = $classReflections[0];

            if (! $classReflection->is(EloquentCollection::class) || ! $classReflection->isGeneric()) {
                return $traverse($type);
            }

            $keyType ??= new IntegerType();

            return $this->generic($classReflection->getName(), $keyType, $modelType);
        });
    }

    public function replaceCollectionsInType(Type $type): Type
    {
        if (! in_array(EloquentCollection::class, $type->getReferencedClasses(), true)) {
            return $type;
        }

        return TypeTraverser::map($type, function ($type, $traverse): Type {
            if ($type instanceof UnionType || $type instanceof IntersectionType) {
                return $traverse($type);
            }

            if (! (new ObjectType(EloquentCollection::class))->isSuperTypeOf($type)->yes()) {
                return $traverse($type);
            }

            $templateType = $type->getTemplateType(EloquentCollection::class, 'TModel');

            return $this->determineCollectionTypeFromModels($templateType) ?? $type;
        });
    }

    private function getTypeFromEloquentCollection(ClassReflection $classReflection): GenericObjectType|null
    {
        $keyType = new BenevolentUnionType([new IntegerType(), new StringType()]);

        $innerValueType = $classReflection->getActiveTemplateTypeMap()->getType('TModel');

        if ($classReflection->is(EloquentCollection::class)) {
            $keyType = new IntegerType();
        }

        if ($innerValueType !== null) {
            return new GenericObjectType(Collection::class, [$keyType, $innerValueType]);
        }

        return null;
    }

    private function getTypeFromIterator(ClassReflection $classReflection): GenericObjectType
    {
        $keyType = new BenevolentUnionType([new IntegerType(), new StringType()]);

        $templateTypes = array_values($classReflection->getActiveTemplateTypeMap()->getTypes());

        if (count($templateTypes) === 1) {
            return new GenericObjectType(Collection::class, [$keyType, $templateTypes[0]]);
        }

        return new GenericObjectType(Collection::class, $templateTypes);
    }
}
