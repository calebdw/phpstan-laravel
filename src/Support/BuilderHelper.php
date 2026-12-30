<?php

declare(strict_types=1);

namespace CalebDW\PhpstanLaravel\Support;

use CalebDW\PhpstanLaravel\Methods\MacroMethodsClassReflectionExtension;
use CalebDW\PhpstanLaravel\Reflection\DynamicWhereParameterReflection;
use CalebDW\PhpstanLaravel\Reflection\EloquentBuilderMethodReflection;
use CalebDW\PhpstanLaravel\Reflection\SimpleParameterReflection;
use Composer\InstalledVersions;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Attributes\UseEloquentBuilder;
use Illuminate\Database\Eloquent\Builder as EloquentBuilder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\Relation;
use Illuminate\Database\Query\Builder as QueryBuilder;
use Illuminate\Support\Str;
use PhpParser\Node\Expr\MethodCall;
use PhpParser\Node\Expr\StaticCall;
use PhpParser\Node\Name;
use PHPStan\Analyser\OutOfClassScope;
use PHPStan\Analyser\Scope as AnalyserScope;
use PHPStan\DependencyInjection\AutowiredParameter;
use PHPStan\DependencyInjection\AutowiredService;
use PHPStan\Node\Expr\TypeExpr;
use PHPStan\Reflection\ClassReflection;
use PHPStan\Reflection\MethodReflection;
use PHPStan\Reflection\MissingMethodFromReflectionException;
use PHPStan\Reflection\ParametersAcceptorSelector;
use PHPStan\Reflection\ReflectionProvider;
use PHPStan\ShouldNotHappenException;
use PHPStan\TrinaryLogic;
use PHPStan\Type\ErrorType;
use PHPStan\Type\Generic\GenericObjectType;
use PHPStan\Type\Generic\TemplateType;
use PHPStan\Type\NeverType;
use PHPStan\Type\ObjectType;
use PHPStan\Type\Type;
use PHPStan\Type\TypeCombinator;
use PHPStan\Type\TypeUtils;
use PHPStan\Type\TypeWithClassName;
use PHPStan\Type\VerbosityLevel;

use function array_flip;
use function array_key_exists;
use function array_shift;
use function collect;
use function count;
use function explode;
use function in_array;
use function is_array;
use function is_string;
use function preg_split;
use function strtolower;
use function substr;
use function ucfirst;
use function version_compare;

use const PREG_SPLIT_DELIM_CAPTURE;

#[AutowiredService]
final class BuilderHelper
{
    public const array MODEL_RETRIEVAL_METHODS = ['first', 'find', 'findMany', 'findOrFail', 'firstOrFail', 'sole'];

    public const array MODEL_CREATION_METHODS = ['make', 'create', 'forceCreate', 'findOrNew', 'firstOrNew', 'updateOrCreate', 'firstOrCreate', 'createOrFirst'];

    /** @var array<lowercase-string, int> */
    private array $passthru;

    /** @var array<string, string> */
    private array $builderNames = [];

    /** @var array<string, array{Type|null, bool}> */
    private array $relationTypes = [];

    public function __construct(
        private ReflectionProvider $reflectionProvider,
        #[AutowiredParameter(ref: '%laravel.modelPropertyType%')]
        private bool $checkProperties,
        private MacroMethodsClassReflectionExtension $macroMethodsClassReflectionExtension,
        private ReflectionHelper $reflectionHelper,
        private CallHelper $callHelper,
    ) {
    }

    public function dynamicWhere(string $methodName, Type $returnObject, Type|null $modelType = null): EloquentBuilderMethodReflection|null
    {
        if (! Str::startsWith($methodName, 'where')) {
            return null;
        }

        if ($this->checkProperties) {
            $modelType ??= $this->getModelType($returnObject);

            if ($modelType !== null) {
                $finder = substr($methodName, 5);

                $segments = preg_split('/(And|Or)(?=[A-Z])/', $finder, -1, PREG_SPLIT_DELIM_CAPTURE);

                if ($segments !== false) {
                    $trinaryLogic = TrinaryLogic::createYes();

                    foreach ($segments as $segment) {
                        if ($segment === 'And' || $segment === 'Or') {
                            continue;
                        }

                        $trinaryLogic = $trinaryLogic->and($modelType->hasInstanceProperty(Str::snake($segment)));
                    }

                    if (! $trinaryLogic->yes()) {
                        return null;
                    }
                }
            }
        }

        $classReflection = $this->reflectionProvider->getClass(QueryBuilder::class);

        if (! $classReflection->hasNativeMethod('dynamicWhere')) {
            throw new ShouldNotHappenException(<<<'TXT'
                Method 'dynamicWhere' not found in QueryBuilder reflection.
                This is known to happen when this extension scans the stubs from
                the IDE-Helper package.
                TXT);
        }

        return new EloquentBuilderMethodReflection(
            $methodName,
            $classReflection,
            [new DynamicWhereParameterReflection()],
            $returnObject,
            true,
        );
    }

    /**
     * This method mimics the `EloquentBuilder::__call` method.
     * Does not handle the case where $methodName exists in `EloquentBuilder`,
     * that should be checked by caller before calling this method.
     *
     * @param  ClassReflection $eloquentBuilder Can be `EloquentBuilder` or a custom builder extending it.
     *
     * @throws MissingMethodFromReflectionException
     * @throws ShouldNotHappenException
     */
    public function searchOnEloquentBuilder(ClassReflection $eloquentBuilder, string $methodName, Type $modelType): MethodReflection|null
    {
        // Check for macros first
        if ($this->macroMethodsClassReflectionExtension->hasMethod($eloquentBuilder, $methodName)) {
            return $this->macroMethodsClassReflectionExtension->getMethod($eloquentBuilder, $methodName);
        }

        $scopeName = 'scope' . ucfirst($methodName);

        foreach ($modelType->getObjectClassReflections() as $reflection) {
            // Check for Scope attribute
            if ($reflection->hasNativeMethod($methodName)) {
                $methodReflection  = $reflection->getNativeMethod($methodName);
                $hasScopeAttribute = $this->reflectionHelper->hasMethodAttribute($methodReflection, Scope::class);

                if (! $methodReflection->isPublic() && $hasScopeAttribute) {
                    $parametersAcceptor = $methodReflection->getVariants()[0];

                    $parameters = $parametersAcceptor->getParameters();
                    // We shift the parameters,
                    // because first parameter is the Builder
                    array_shift($parameters);

                    $returnType = $parametersAcceptor->getReturnType();

                    return new EloquentBuilderMethodReflection(
                        $methodName,
                        $methodReflection->getDeclaringClass(),
                        $parameters,
                        $returnType,
                        $parametersAcceptor->isVariadic(),
                    );
                }
            }

            // Check for @method phpdoc tags
            if (array_key_exists($scopeName, $reflection->getMethodTags())) {
                $methodTag = $reflection->getMethodTags()[$scopeName];

                $parameters = [];
                foreach ($methodTag->getParameters() as $parameterName => $parameterTag) {
                    $parameters[] = new SimpleParameterReflection(
                        $parameterName,
                        $parameterTag->getType(),
                        $parameterTag->isOptional(),
                        $parameterTag->passedByReference(),
                        $parameterTag->isVariadic(),
                        $parameterTag->getDefaultValue(),
                    );
                }

                // We shift the parameters,
                // because first parameter is the Builder
                array_shift($parameters);

                return new EloquentBuilderMethodReflection(
                    $scopeName,
                    $reflection,
                    $parameters,
                    $methodTag->getReturnType(),
                );
            }

            if ($reflection->hasNativeMethod($scopeName)) {
                $methodReflection   = $reflection->getNativeMethod($scopeName);
                $parametersAcceptor = $methodReflection->getVariants()[0];

                $parameters = $parametersAcceptor->getParameters();
                // We shift the parameters,
                // because first parameter is the Builder
                array_shift($parameters);

                $returnType = $parametersAcceptor->getReturnType();

                return new EloquentBuilderMethodReflection(
                    $scopeName,
                    $methodReflection->getDeclaringClass(),
                    $parameters,
                    $returnType,
                    $parametersAcceptor->isVariadic(),
                );
            }
        }

        $queryBuilderType = $this->queryBuilderType($eloquentBuilder);

        if ($queryBuilderType->hasMethod($methodName)->yes()) {
            return $queryBuilderType->getMethod($methodName, new OutOfClassScope());
        }

        return $this->dynamicWhere($methodName, $this->getBuilderType($eloquentBuilder->getName(), $modelType), $modelType);
    }

    public function queryBuilderType(ClassReflection $eloquentBuilder): Type
    {
        $fallback = new ObjectType(QueryBuilder::class);

        if (! $eloquentBuilder->hasMethod('toBase')) {
            return $fallback;
        }

        $types = [];

        foreach ($eloquentBuilder->getMethod('toBase', new OutOfClassScope())->getVariants() as $variant) {
            $type    = $variant->getReturnType();
            $types[] = $fallback->isSuperTypeOf($type)->yes() ? $type : $fallback;
        }

        return TypeCombinator::union(...$types);
    }

    public function getModelType(ClassReflection|Type $type): Type|null
    {
        if ($type instanceof ClassReflection) {
            $type = $type->getObjectType();
        }

        $modelType = $type->getTemplateType(EloquentBuilder::class, 'TModel');

        if ($modelType instanceof ErrorType) {
            $modelType = $type->getTemplateType(Relation::class, 'TRelatedModel');
        }

        return $modelType instanceof ErrorType ? null : $modelType;
    }

    public function getBuilderType(string $builderClassName, Type $modelType): ObjectType
    {
        if (! $this->reflectionProvider->getClass($builderClassName)->isGeneric()) {
            return new ObjectType($builderClassName);
        }

        return new GenericObjectType($builderClassName, [$modelType]);
    }

    public function determineBuilderName(string $modelClassName): string
    {
        return $this->builderNames[$modelClassName] ??= $this->resolveBuilderName($modelClassName);
    }

    private function resolveBuilderName(string $modelClassName): string
    {
        $modelReflection = $this->reflectionProvider->getClass($modelClassName);
        $method          = $modelReflection->getNativeMethod('newEloquentBuilder');

        if ($method->getDeclaringClass()->getName() === Model::class) {
            $laravelVersion = InstalledVersions::getVersion('laravel/framework')
                ?? InstalledVersions::getVersion('illuminate/database')
                ?? '0';
            $builderClass   = $this->reflectionHelper->attributeClassName(
                $modelReflection,
                UseEloquentBuilder::class,
                inherited: version_compare($laravelVersion, '13.31.0.0', '>='),
            );

            if (
                $builderClass !== null
                && $this->reflectionProvider->hasClass($builderClass)
                && $this->reflectionProvider->getClass($builderClass)->is(EloquentBuilder::class)
            ) {
                return $builderClass;
            }

            $builderClass = $this->reflectionHelper->classStringPropertyDefault($modelReflection, 'builder');

            if (
                $builderClass !== null
                && $this->reflectionProvider->hasClass($builderClass)
                && $this->reflectionProvider->getClass($builderClass)->is(EloquentBuilder::class)
            ) {
                return $builderClass;
            }
        }

        $returnType = $method->getVariants()[0]->getReturnType();

        if (in_array(EloquentBuilder::class, $returnType->getReferencedClasses(), true)) {
            return EloquentBuilder::class;
        }

        $classNames = $returnType->getObjectClassNames();

        if (count($classNames) === 1) {
            return $classNames[0];
        }

        return $returnType->describe(VerbosityLevel::value());
    }

    /**
     * @param  array<int, string|TypeWithClassName>|string|TypeWithClassName $models
     *
     * @return ($models is array<int, string|TypeWithClassName> ? Type : ObjectType)
     */
    public function getBuilderTypeForModels(array|string|TypeWithClassName $models): Type
    {
        // A single model is by far the common case, and does not need grouping.
        if (! is_array($models)) {
            return is_string($models)
                ? $this->getBuilderType($this->determineBuilderName($models), new ObjectType($models))
                : $this->getBuilderType($this->determineBuilderName($models->getClassName()), $models);
        }

        return collect()
            ->wrap($models)
            ->unique()
            ->mapWithKeys(static function ($model) {
                if (is_string($model)) {
                    return [$model => new ObjectType($model)];
                }

                return [$model->getClassName() => $model];
            })
            ->mapToGroups(fn ($type, $class) => [$this->determineBuilderName($class) => $type])
            ->map(fn ($models, $builder) => $this->getBuilderType($builder, TypeCombinator::union(...$models)))
            ->values()
            ->pipe(static fn ($types) => TypeCombinator::union(...$types));
    }

    public function relationType(Type $modelType, Type $relationNames): Type|null
    {
        return $this->resolveRelationType($modelType, $relationNames)[0];
    }

    /** @return array{Type|null, bool} */
    private function resolveRelationType(Type $modelType, Type $relationNames): array
    {
        if (TypeUtils::containsTemplateType($relationNames) || ! $relationNames->isConstantScalarValue()->yes()) {
            return [null, false];
        }

        $key = $modelType->describe(VerbosityLevel::cache()) . ' ' . $relationNames->describe(VerbosityLevel::cache());

        return $this->relationTypes[$key] ??= $this->walkRelationType($modelType, $relationNames);
    }

    /** @return array{Type|null, bool} */
    private function walkRelationType(Type $modelType, Type $relationNames): array
    {
        $results        = [];
        $unknownFailure = false;

        foreach ($relationNames->getConstantStrings() as $relation) {
            $relatedType = $modelType;

            foreach (explode('.', explode(':', $relation->getValue(), 2)[0]) as $name) {
                if ($name === '') {
                    continue 2;
                }

                $relations = [];

                foreach (TypeUtils::flattenTypes($relatedType) as $type) {
                    if (! $type->hasMethod($name)->yes()) {
                        $unknownFailure = $unknownFailure || $this->isUnknownModelType($type);

                        continue;
                    }

                    $returnType = ParametersAcceptorSelector::selectFromTypes(
                        [],
                        $type->getMethod($name, new OutOfClassScope())->getVariants(),
                        false,
                    )->getReturnType();

                    if (! (new ObjectType(Relation::class))->isSuperTypeOf($returnType)->yes()) {
                        $unknownFailure = $unknownFailure || $this->isUnknownModelType($type);

                        continue;
                    }

                    $relations[] = $returnType;
                }

                if ($relations === []) {
                    continue 2;
                }

                $relationType = TypeCombinator::union(...$relations);
                $relatedType  = $relationType->getTemplateType(Relation::class, 'TRelatedModel');
            }

            $results[] = $relationType;
        }

        return [$results === [] ? null : TypeCombinator::union(...$results), $unknownFailure];
    }

    private function isUnknownModelType(Type $type): bool
    {
        $classes = $type->getObjectClassReflections();

        if ($classes === []) {
            return true;
        }

        foreach ($classes as $class) {
            if ($class->is(Model::class) && $class->isAbstract()) {
                return true;
            }
        }

        return false;
    }

    public function determineBuilderType(Type $modelType, Type|null $relationNames = null): Type
    {
        if ($relationNames !== null) {
            [$relationType, $unknownFailure] = $this->resolveRelationType($modelType, $relationNames);
            $related                         = $relationType?->getTemplateType(Relation::class, 'TRelatedModel');

            if ($related !== null) {
                $modelType = $related;
            } elseif ($unknownFailure) {
                $modelType = new ObjectType(Model::class);
            }
        }

        $results = [];

        foreach ($modelType instanceof TemplateType ? [$modelType] : TypeUtils::flattenTypes($modelType) as $type) {
            foreach ($type->getObjectClassNames() as $className) {
                if (! $this->reflectionProvider->hasClass($className)) {
                    continue;
                }

                $class = $this->reflectionProvider->getClass($className);

                if (! $class->is(Model::class)) {
                    continue;
                }

                try {
                    $builderClass = $this->determineBuilderName($className);
                } catch (MissingMethodFromReflectionException) {
                    $builderClass = EloquentBuilder::class;
                }

                $results[] = $this->getBuilderType($builderClass, $type);
            }
        }

        return $results === [] ? new NeverType() : TypeCombinator::union(...$results);
    }

    public function isNativeBuilderMethod(MethodReflection $method): bool
    {
        $class = $method->getDeclaringClass();
        $name  = $method->getName();

        return $class->is(EloquentBuilder::class)
            && $class->hasNativeMethod($name)
            && $class->getNativeMethod($name)->getDeclaringClass()->getName() === EloquentBuilder::class;
    }

    public function templateStaticCallReturnType(StaticCall $methodCall, AnalyserScope $scope): Type|null
    {
        if ($methodCall->class instanceof Name || $methodCall->isFirstClassCallable()) {
            return null;
        }

        $modelType = $this->callHelper->receiverType($methodCall, $scope);

        if (! TypeUtils::containsTemplateType($modelType)) {
            return null;
        }

        $builderType = $this->determineBuilderType($modelType);

        if ($builderType instanceof NeverType) {
            return null;
        }

        return $scope->getType(new MethodCall(new TypeExpr($builderType), $methodCall->name, $methodCall->getArgs()));
    }

    public function methodIsBuilderPassthru(string $methodName): bool
    {
        return isset($this->getEloquentBuilderPassthru()[strtolower($methodName)]);
    }

    /** @return array<lowercase-string, int> */
    private function getEloquentBuilderPassthru(): array
    {
        if (isset($this->passthru)) {
            return $this->passthru;
        }

        if (! $this->reflectionProvider->hasClass(EloquentBuilder::class)) {
            return $this->passthru = [];
        }

        /** @var list<lowercase-string> $passthru */
        $passthru = $this->reflectionProvider
            ->getClass(EloquentBuilder::class)
            ->getNativeReflection()
            ->getDefaultProperties()['passthru'] ?? [];

        // Flipped so lookups are a hash hit rather than a linear scan.
        return $this->passthru = array_flip($passthru);
    }
}
