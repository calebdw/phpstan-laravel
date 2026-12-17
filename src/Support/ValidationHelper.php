<?php

declare(strict_types=1);

namespace CalebDW\PhpstanLaravel\Support;

use CalebDW\PhpstanLaravel\Validation\ValidationRuleContext;
use CalebDW\PhpstanLaravel\Validation\ValidationRuleExtension;
use CalebDW\PhpstanLaravel\Validation\ValidationRuleResult;
use Closure;
use Illuminate\Contracts\Validation\Factory as ValidationFactory;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Contracts\Validation\Validator as ValidatorContract;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\UploadedFile;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\ArrayRule;
use Illuminate\Validation\Rules\Dimensions;
use Illuminate\Validation\Rules\Enum;
use Illuminate\Validation\Rules\ExcludeIf;
use Illuminate\Validation\Rules\ExcludeUnless;
use Illuminate\Validation\Rules\File;
use Illuminate\Validation\Rules\In;
use Illuminate\Validation\Validator;
use PhpParser\Node;
use PhpParser\Node\Expr;
use PhpParser\Node\Expr\Array_;
use PhpParser\Node\Expr\CallLike;
use PhpParser\Node\Expr\ClassConstFetch;
use PhpParser\Node\Expr\MethodCall;
use PhpParser\Node\Expr\New_;
use PhpParser\Node\Expr\NullsafeMethodCall;
use PhpParser\Node\Expr\StaticCall;
use PhpParser\Node\Expr\Ternary;
use PhpParser\Node\FunctionLike;
use PhpParser\Node\Identifier;
use PhpParser\Node\Name;
use PhpParser\Node\Scalar;
use PhpParser\Node\Scalar\Int_;
use PhpParser\Node\Scalar\String_;
use PhpParser\Node\Stmt\Class_;
use PhpParser\Node\Stmt\ClassMethod;
use PhpParser\NodeFinder;
use PHPStan\Analyser\Scope;
use PHPStan\Analyser\ScopeContext;
use PHPStan\Analyser\ScopeFactory;
use PHPStan\DependencyInjection\AutowiredParameter;
use PHPStan\DependencyInjection\AutowiredService;
use PHPStan\DependencyInjection\Container;
use PHPStan\Parser\Parser;
use PHPStan\Parser\ParserErrorsException;
use PHPStan\Reflection\ClassReflection;
use PHPStan\Reflection\ParametersAcceptorSelector;
use PHPStan\Reflection\ReflectionProvider;
use PHPStan\Type\Accessory\AccessoryArrayListType;
use PHPStan\Type\Accessory\AccessoryNumericStringType;
use PHPStan\Type\ArrayType;
use PHPStan\Type\BooleanType;
use PHPStan\Type\Constant\ConstantArrayTypeBuilder;
use PHPStan\Type\Constant\ConstantBooleanType;
use PHPStan\Type\Constant\ConstantFloatType;
use PHPStan\Type\Constant\ConstantIntegerType;
use PHPStan\Type\Constant\ConstantStringType;
use PHPStan\Type\ConstantTypeHelper;
use PHPStan\Type\ErrorType;
use PHPStan\Type\FloatType;
use PHPStan\Type\Generic\GenericObjectType;
use PHPStan\Type\IntegerRangeType;
use PHPStan\Type\IntegerType;
use PHPStan\Type\MixedType;
use PHPStan\Type\NeverType;
use PHPStan\Type\NullType;
use PHPStan\Type\ObjectShapeType;
use PHPStan\Type\ObjectType;
use PHPStan\Type\StringType;
use PHPStan\Type\Type;
use PHPStan\Type\TypeCombinator;
use PHPStan\Type\TypeUtils;
use Throwable;

use function array_column;
use function array_filter;
use function array_intersect;
use function array_is_list;
use function array_key_exists;
use function array_map;
use function array_pad;
use function array_shift;
use function count;
use function explode;
use function implode;
use function in_array;
use function is_int;
use function is_numeric;
use function is_string;
use function str_contains;
use function str_starts_with;
use function strtolower;

use const INF;
use const NAN;

/**
 * @phpstan-type Field array{
 *     required: bool,
 *     nullable: bool,
 *     type: Type,
 *     strippable: bool,
 *     excludable: bool
 * }
 * @phpstan-type Rules array{fields: array<array-key, Field>, open: bool}
 * @phpstan-type Tokens array{
 *     names: list<string>,
 *     enum: string|null,
 *     min: int|null,
 *     max: int|null,
 *     in: list<Type>,
 *     accepted: list<Type>,
 *     strippable: bool,
 *     strict: bool
 * }
 * @phpstan-type Group array{type: Type, kept: bool, keptWhenSent: bool, keepsParent: bool}
 * @phpstan-type Shape array{type: Type, anyKept: bool, allKeepParent: bool, keepsList: bool}
 */
#[AutowiredService]
final class ValidationHelper
{
    /** Implicit rules that fail when the key is absent. */
    private const array PRESENCE_RULES = ['required', 'present', 'accepted', 'declined'];

    /** `missing` fails when the key is present, so like `exclude` it leaves the key out. */
    private const array EXCLUDE_RULES = ['exclude', 'exclude_if', 'exclude_unless', 'exclude_with', 'exclude_without', 'missing'];

    /** @var array<string, Type|null> */
    private array $shapes = [];

    /** Whether the shape that is being built leaves every rule to the parser. */
    private bool $ignoresExtensions = false;

    private bool $stripsUnvalidatedKeys;

    /** The rule objects that put an uploaded file on the field. */
    private Type $fileRules;

    /** The rule objects Laravel wraps instead of casting to a string. */
    private Type $wrappedRules;

    /** @var array<string, array<string, Type>> */
    private array $properties = [];

    public function __construct(
        #[AutowiredParameter(ref: '@currentPhpVersionSimpleDirectParser')]
        private Parser $parser,
        private ReflectionProvider $reflectionProvider,
        private TypeHelper $typeHelper,
        private CallHelper $callHelper,
        private ContainerHelper $containerHelper,
        private ScopeFactory $scopeFactory,
        private Container $container,
    ) {
        $this->fileRules = TypeCombinator::union(
            new ObjectType(File::class),
            new ObjectType(Dimensions::class),
        );

        $this->wrappedRules = TypeCombinator::union(
            new ObjectType(Closure::class),
            new ObjectType(ValidationRule::class),
            // Deprecated, but user rules still implement them.
            new ObjectType('Illuminate\Contracts\Validation\Rule'),
            new ObjectType('Illuminate\Contracts\Validation\InvokableRule'),
        );
    }

    public function validatedShape(ClassReflection $class): Type|null
    {
        if (! $class->is(FormRequest::class)) {
            return null;
        }

        $key = $class->getCacheKey();

        if (array_key_exists($key, $this->shapes)) {
            return $this->shapes[$key];
        }

        $finished           = $this->shapes;
        $ignoresExtensions  = $this->ignoresExtensions;
        $this->shapes[$key] = null;

        try {
            // An extension gets the type of its rule, and a rule such as `new Same($this->title)` asks for this
            // request again. It then gets the shape without the extensions, because PHPStan caches a missing property.
            if ($this->extensions() !== []) {
                $this->ignoresExtensions = true;
                $this->shapes[$key]      = $this->buildShape($class);
            }

            $this->ignoresExtensions = false;
            $shape                   = $this->buildShape($class);
        } finally {
            // Another request that was built meanwhile can hold a type of the unfinished shape.
            $this->shapes            = $finished;
            $this->ignoresExtensions = $ignoresExtensions;
        }

        return $this->shapes[$key] = $shape;
    }

    private function buildShape(ClassReflection $class): Type|null
    {
        $returns = $this->rulesPerReturn($class);

        if (array_filter(array_column($returns, 'fields')) === []) {
            return null;
        }

        $shapes                                  = array_map($this->shape(...), $returns);
        $this->properties[$class->getCacheKey()] = $this->topLevel(...$shapes);

        return TypeCombinator::union(...$shapes);
    }

    public function propertyType(ClassReflection $class, string $name): Type|null
    {
        $this->validatedShape($class);

        return $this->properties[$class->getCacheKey()][$name] ?? null;
    }

    public function shapeFromRulesExpr(Expr $expr, Scope $scope, CallLike $call): Type|null
    {
        if (! $expr instanceof Array_) {
            return null;
        }

        $rules = $this->rulesFromArray($expr, $scope->getClassReflection(), $scope, $call);

        return $rules['fields'] === [] ? null : $this->shape($rules);
    }

    public function objectShape(Type $shape): ObjectShapeType|null
    {
        $properties = $this->topLevel($shape);

        return $properties === [] ? null : new ObjectShapeType($properties, []);
    }

    /** @param list<string> $keys */
    public function pick(Type $shape, array $keys): Type
    {
        $builder = ConstantArrayTypeBuilder::createEmpty();

        foreach ($keys as $key) {
            $offset = new ConstantStringType($key);
            $builder->setOffsetValueType(
                $offset,
                $shape->getOffsetValueType($offset),
                ! $shape->hasOffsetValueType($offset)->yes(),
            );
        }

        return $builder->getArray();
    }

    public function shapeFromRulesArg(CallLike $call, Scope $scope, string $name = 'rules', int $position = 1): Type|null
    {
        $rules = $call->getArg($name, $position);

        return $rules === null ? null : $this->shapeFromRulesExpr($rules->value, $scope, $call);
    }

    public function validator(Type $shape, bool $concrete = true): Type
    {
        return new GenericObjectType($concrete ? Validator::class : ValidatorContract::class, [$shape]);
    }

    public function validatedShapeFromType(Type $type): Type|null
    {
        $shapes = [];

        foreach (TypeUtils::flattenTypes($type) as $member) {
            $shape = $member->getTemplateType(Validator::class, 'TValidated');

            if ($shape instanceof ErrorType) {
                $shape = $member->getTemplateType(ValidatorContract::class, 'TValidated');
            }

            if ($shape instanceof ErrorType) {
                continue;
            }

            $shapes[] = $shape;
        }

        return $shapes === [] ? null : TypeCombinator::union(...$shapes);
    }

    /**
     * One request runs one return, so each has its own shape. A return the
     * parser cannot read may hold any key, which leaves no shape to give.
     *
     * @return list<Rules>
     */
    private function rulesPerReturn(ClassReflection $class): array
    {
        if (! $class->hasNativeMethod('rules')) {
            return [];
        }

        $class = $class->getNativeMethod('rules')->getDeclaringClass();
        $file  = $class->getFileName();

        if ($file === null) {
            return [];
        }

        try {
            $stmts = $this->parser->parseFile($file);
        } catch (ParserErrorsException) {
            return [];
        }

        $method = $this->rulesMethod($stmts, $class->getName());

        if ($method?->stmts === null) {
            return [];
        }

        $returns = [];

        foreach (ReturnFinder::find($method->stmts) as $return) {
            if (! $return->expr instanceof Array_) {
                return [];
            }

            $returns[] = $this->rulesFromArray($return->expr, $class);
        }

        return $returns;
    }

    /** @param  array<int, Node> $stmts */
    private function rulesMethod(array $stmts, string $className): ClassMethod|null
    {
        foreach ((new NodeFinder())->findInstanceOf($stmts, Class_::class) as $node) {
            $name = $node->namespacedName?->toString() ?? $node->name?->toString();

            if ($name !== $className) {
                continue;
            }

            foreach ($node->getMethods() as $method) {
                if ($method->name->toString() === 'rules') {
                    return $method;
                }
            }
        }

        return null;
    }

    /**
     * A key or a spread the parser cannot read leaves the rules open: the
     * request can return more keys than the fields name.
     *
     * @return Rules
     */
    private function rulesFromArray(Array_ $array, ClassReflection|null $class, Scope|null $scope = null, CallLike|null $call = null): array
    {
        $fields   = [];
        $open     = false;
        $keyScope = $scope ?? $this->classScope($class);

        foreach ($array->items as $item) {
            if ($item->unpack) {
                $spread = $item->value instanceof Array_
                    ? $this->rulesFromArray($item->value, $class, $scope, $call)
                    : $this->parentRules($item->value, $class);
                $open   = $open || ($spread['open'] ?? true);

                // PHP gives the integer keys of a spread a new number.
                foreach ($spread['fields'] ?? [] as $path => $field) {
                    if (is_int($path)) {
                        $fields[] = $field;
                    } else {
                        $fields[$path] = $field;
                    }
                }

                continue;
            }

            $paths = $item->key === null ? [] : $this->paths($item->key, $keyScope);

            if ($paths === []) {
                $open = true;

                continue;
            }

            $field = $this->fieldFromRules($item->value, $class, $scope, $call);

            foreach ($paths as $path) {
                $fields[$path] = count($paths) === 1
                    ? $field
                    : $this->alternativeField($fields[$path] ?? null, $field);
            }
        }

        return ['fields' => $fields, 'open' => $open];
    }

    /** Resolves constants and declared types, and knows no local variables. */
    private function classScope(ClassReflection|null $class): Scope|null
    {
        $file = $class?->getFileName();

        return $class === null || $file === null
            ? null
            : $this->scopeFactory->create(ScopeContext::create($file))->enterClass($class);
    }

    /**
     * @param Field|null $previous
     * @param Field      $field
     *
     * @return Field
     */
    private function alternativeField(array|null $previous, array $field): array
    {
        return [
            'required' => $previous !== null && $previous['required'] && $field['required'],
            'nullable' => ($previous['nullable'] ?? false) || $field['nullable'],
            'type' => $previous === null ? $field['type'] : TypeCombinator::union($previous['type'], $field['type']),
            'strippable' => ($previous['strippable'] ?? false) || $field['strippable'],
            'excludable' => ($previous['excludable'] ?? false) || $field['excludable'],
        ];
    }

    /**
     * The rules behind `...parent::rules()`, or null for any other spread and
     * for a parent that does not always return the same rules.
     *
     * @return Rules|null
     */
    private function parentRules(Expr $expr, ClassReflection|null $class): array|null
    {
        if (
            ! $expr instanceof StaticCall
            || ! $expr->class instanceof Name
            || ! $expr->name instanceof Identifier
            || $expr->class->toLowerString() !== 'parent'
            || $expr->name->toLowerString() !== 'rules'
        ) {
            return null;
        }

        $parent  = $class?->getParentClass();
        $returns = $parent === null ? [] : $this->rulesPerReturn($parent);

        return count($returns) === 1 ? $returns[0] : null;
    }

    /** @return Field */
    private function fieldFromRules(Expr $expr, ClassReflection|null $class, Scope|null $scope, CallLike|null $call): array
    {
        $required   = true;
        $nullable   = false;
        $strippable = false;
        $excludable = false;
        $types      = [];

        foreach ($this->ruleBranches($expr) as $branch) {
            $tokens     = $this->ruleTokens($branch, $class, $scope, $call);
            $required   = $required
                && array_intersect($tokens['names'], self::PRESENCE_RULES) !== []
                && ! in_array('sometimes', $tokens['names'], true);
            $nullable   = $nullable || in_array('nullable', $tokens['names'], true);
            $strippable = $strippable || $tokens['strippable'];
            $excludable = $excludable || array_intersect($tokens['names'], self::EXCLUDE_RULES) !== [];

            // `exclude` and `missing` always drop the key; a conditional exclude keeps its type.
            if (array_intersect($tokens['names'], ['exclude', 'missing']) !== []) {
                continue;
            }

            $type     = $this->fieldType($tokens);
            $types[]  = $type;
            $nullable = $nullable || TypeCombinator::containsNull($type);
        }

        return [
            'required' => $required,
            'nullable' => $nullable,
            'type' => $types === [] ? new MixedType() : TypeCombinator::union(...$types),
            'strippable' => $strippable && $this->stripsUnvalidatedKeys(),
            'excludable' => $excludable,
        ];
    }

    /**
     * Whether validated() drops an array parent that has child rules.
     *
     * An application can turn this off with includeUnvalidatedArrayKeys(), and
     * the booted container answers for the one being analysed. A validator the
     * container cannot build answers with Laravel's own default.
     */
    private function stripsUnvalidatedKeys(): bool
    {
        if (isset($this->stripsUnvalidatedKeys)) {
            return $this->stripsUnvalidatedKeys;
        }

        $factory = $this->containerHelper->resolve(ValidationFactory::class);

        try {
            $validator = $factory instanceof ValidationFactory ? $factory->make([], []) : null;
        } catch (Throwable) {
            $validator = null;
        }

        return $this->stripsUnvalidatedKeys = ! $validator instanceof Validator
            || $validator->excludeUnvalidatedArrayKeys;
    }

    /**
     * Splits every ternary, whole or inside a rule array, so that each branch
     * is one list of rules. The rules of a literal spread join that list.
     *
     * @return list<list<Expr>>
     */
    private function ruleBranches(Expr $expr): array
    {
        if ($expr instanceof Ternary) {
            return [
                ...$this->ruleBranches($expr->if ?? $expr->cond),
                ...$this->ruleBranches($expr->else),
            ];
        }

        if (! $expr instanceof Array_) {
            return [[$expr]];
        }

        $branches = [[]];

        foreach ($expr->items as $item) {
            $values = $item->unpack || $item->value instanceof Ternary
                ? $this->ruleBranches($item->value)
                : [[$item->value]];
            $next   = [];

            foreach ($branches as $branch) {
                foreach ($values as $value) {
                    $next[] = [...$branch, ...$value];
                }
            }

            $branches = $next;
        }

        return $branches;
    }

    /**
     * @param list<Expr> $rules
     *
     * @return Tokens
     */
    private function ruleTokens(array $rules, ClassReflection|null $class, Scope|null $scope, CallLike|null $call): array
    {
        $names      = [];
        $enum       = null;
        $min        = null;
        $max        = null;
        $in         = [];
        $accepted   = [];
        $strippable = false;
        $strict     = false;

        foreach ($rules as $rule) {
            if ($rule instanceof String_) {
                foreach (explode('|', $rule->value) as $token) {
                    [$name, $arg] = array_pad(explode(':', $token, 2), 2, null);
                    $name         = strtolower((string) $name);
                    $names[]      = $name;
                    $strippable   = $strippable || ($arg === null && in_array($name, ['array', 'list'], true));

                    if ($name === 'enum' && is_string($arg) && $arg !== '' && $this->reflectionProvider->hasClass($arg)) {
                        $enum = $this->reflectionProvider->getClass($arg)->getName();
                    }

                    if ($name === 'min') {
                        $min = $this->intParam($arg);
                    }

                    if ($name === 'max') {
                        $max = $this->intParam($arg);
                    }

                    if (($name === 'boolean' || $name === 'bool') && $arg === 'strict') {
                        $strict = true;
                    }

                    if ($name === 'between' && is_string($arg)) {
                        [$low, $high] = array_pad(explode(',', $arg, 2), 2, null);
                        $min          = $this->intParam($low);
                        $max          = $this->intParam($high);
                    }

                    if ($name !== 'in' || ! is_string($arg) || $arg === '') {
                        continue;
                    }

                    foreach (explode(',', $arg) as $value) {
                        $in[] = new ConstantStringType($value);
                    }
                }

                continue;
            }

            if ($rule instanceof FunctionLike) {
                continue;
            }

            $result = $this->extensionResult($rule, $class, $scope, $call);

            if ($result !== null) {
                $accepted[] = $result->type;
                $names      = [
                    ...$names,
                    ...($result->nullable ? ['nullable'] : []),
                    ...($result->guaranteesPresence ? ['present'] : []),
                    ...($result->sometimes ? ['sometimes'] : []),
                    ...($result->mayExclude ? ['exclude_if'] : []),
                ];
                $strippable = $strippable || $result->stripsUnvalidatedKeys;

                continue;
            }

            $root      = $this->chainRoot($rule);
            $enumClass = $this->enumClass($root, $class, $scope);

            if ($enumClass !== null) {
                $names[] = 'enum';
                $enum    = $enumClass;

                continue;
            }

            $values = $this->inValues($root, $class, $scope);

            foreach ($values as $value) {
                $names[] = 'in';
                $in[]    = $value;
            }

            if ($this->ruleCall($rule, $class, ExcludeIf::class, 'excludeIf', $scope) !== null) {
                $names[] = 'exclude_if';
            }

            if ($this->ruleCall($rule, $class, ExcludeUnless::class, 'excludeUnless', $scope) !== null) {
                $names[] = 'exclude_unless';
            }

            $type       = $scope?->getType($rule) ?? $this->unscopedRuleType($root, $class);
            $strippable = $strippable || $this->castsToArray($rule, $type, $class, $scope);

            if ($type !== null && (new ObjectType(ArrayRule::class))->isSuperTypeOf($type)->yes()) {
                $names[] = 'array';
            }

            if ($values !== [] || ! $this->isFileRule($type)) {
                continue;
            }

            $names[] = 'file';
        }

        return [
            'names' => $names,
            'enum' => $enum,
            'min' => $min,
            'max' => $max,
            'in' => $in,
            'accepted' => $accepted,
            'strippable' => $strippable,
            'strict' => $strict,
        ];
    }

    /** @return array<ValidationRuleExtension> */
    private function extensions(): array
    {
        /** @var array<ValidationRuleExtension> $extensions */
        $extensions = $this->container->getServicesByTag(ValidationRuleExtension::TAG);

        return $extensions;
    }

    /**
     * Extensions that read the same rule give alternatives, so a promise needs
     * all of them and a possibility needs one.
     */
    private function extensionResult(Expr $rule, ClassReflection|null $class, Scope|null $scope, CallLike|null $call): ValidationRuleResult|null
    {
        $extensions = $this->ignoresExtensions ? [] : $this->extensions();

        if ($extensions === []) {
            return null;
        }

        $type    = ($scope ?? $this->classScope($class))?->getType($rule);
        $context = new ValidationRuleContext(
            scope: $scope,
            declaringClass: $scope === null ? $class : null,
            rulesMethod: $scope === null ? $class?->getNativeMethod('rules') : null,
            ruleType: $type instanceof MixedType ? null : $type,
            validationCall: $call,
        );
        $result  = null;

        foreach ($extensions as $extension) {
            $next = $extension->getTypeFromRule($rule, $context);

            if ($next === null || $result === null) {
                $result ??= $next;

                continue;
            }

            $result = new ValidationRuleResult(
                TypeCombinator::union($result->type, $next->type),
                nullable: $result->nullable || $next->nullable,
                guaranteesPresence: $result->guaranteesPresence && $next->guaranteesPresence,
                sometimes: $result->sometimes || $next->sometimes,
                mayExclude: $result->mayExclude || $next->mayExclude,
                stripsUnvalidatedKeys: $result->stripsUnvalidatedKeys || $next->stripsUnvalidatedKeys,
            );
        }

        return $result;
    }

    /**
     * Narrows the type of the rules the parser reads to the values that every
     * extension result accepts. Types that exclude each other are joined.
     *
     * @param Tokens $tokens
     */
    private function fieldType(array $tokens): Type
    {
        $type = $this->valueType($tokens);

        if ($tokens['accepted'] === []) {
            return $type;
        }

        $accepted        = TypeCombinator::intersect(...$tokens['accepted']);
        $comparesStrings = $tokens['in'] !== []
            || $tokens['enum'] !== null
            || array_intersect($tokens['names'], ['integer', 'int']) !== [];
        $narrowed        = TypeCombinator::intersect(
            $comparesStrings && ! $accepted instanceof MixedType ? $this->withSameString($type) : $type,
            $accepted,
        );

        return $narrowed instanceof NeverType ? TypeCombinator::union($type, ...$tokens['accepted']) : $narrowed;
    }

    /**
     * `in`, `enum` and `integer` compare the string of a value: `in:1` is read
     * as '1', but 1, 1.0 and true pass it too.
     */
    private function withSameString(Type $type): Type
    {
        $strings = $type->toString();
        $types   = $type->isConstantScalarValue()->yes() ? [$type, $strings, $strings->toArrayKey()] : [$type];

        foreach ([new ConstantBooleanType(true), new ConstantBooleanType(false), new FloatType()] as $scalar) {
            if ($strings->isSuperTypeOf($scalar->toString())->no()) {
                continue;
            }

            $types[] = $scalar;
        }

        return TypeCombinator::union(...$types);
    }

    private function chainRoot(Expr $expr): Expr
    {
        while ($expr instanceof MethodCall || $expr instanceof NullsafeMethodCall) {
            $expr = $expr->var;
        }

        return $expr;
    }

    private function isFileRule(Type|null $type): bool
    {
        return $type !== null && $this->fileRules->isSuperTypeOf($type)->yes();
    }

    /**
     * Laravel declares no native return types on its rule builders, so a
     * static call is read through its PHPDoc.
     */
    private function unscopedRuleType(Expr $root, ClassReflection|null $inClass): Type|null
    {
        if ((! $root instanceof StaticCall && ! $root instanceof New_) || ! $root->class instanceof Name) {
            return null;
        }

        $class = $this->resolveName($root->class, $inClass);

        if (! $this->reflectionProvider->hasClass($class)) {
            return null;
        }

        if ($root instanceof New_) {
            return new ObjectType($class);
        }

        $reflection = $this->reflectionProvider->getClass($class);

        if (! $root->name instanceof Identifier || ! $reflection->hasNativeMethod($root->name->toString())) {
            return null;
        }

        return ParametersAcceptorSelector::selectFromTypes(
            array_map(static fn () => new MixedType(), $root->getArgs()),
            $reflection->getNativeMethod($root->name->toString())->getVariants(),
            false,
        )->getReturnType();
    }

    /**
     * validated() drops a parent whose rules hold an exact `array` or `list`.
     *
     * Laravel wraps a closure and a rule contract, and casts every other rule
     * object to a string, so a rule object strips the parent only when that
     * string is exactly `array`. A rule the parser cannot place may be.
     */
    private function castsToArray(Expr $rule, Type|null $type, ClassReflection|null $class, Scope|null $scope): bool
    {
        $args = $this->ruleCall($rule, $class, ArrayRule::class, 'array', $scope);

        if ($args !== null) {
            return $this->withoutKeys($args, $scope);
        }

        if ($type === null) {
            return true;
        }

        return ! $this->wrappedRules->isSuperTypeOf($type)->yes() && ! $this->isRuleBuilder($type);
    }

    /**
     * Every builder Laravel ships casts to its own rule name, so none of them
     * reads as `array`. `Rule::array()` is the exception, and only the call
     * that built it says whether it carries keys.
     */
    private function isRuleBuilder(Type $type): bool
    {
        $names = $type->getObjectClassNames();

        if ($names === []) {
            return false;
        }

        foreach ($names as $name) {
            if ($name === ArrayRule::class || ! str_starts_with($name, 'Illuminate\\Validation\\Rules\\')) {
                return false;
            }
        }

        return true;
    }

    /**
     * `Rule::array()` casts to a bare `array` only when its keys come from an
     * empty array; any other argument becomes a key.
     *
     * @param list<Expr> $args
     */
    private function withoutKeys(array $args, Scope|null $scope): bool
    {
        if (count($args) !== 1) {
            return $args === [];
        }

        if ($scope === null) {
            return $args[0] instanceof Array_ ? $args[0]->items === [] : ! $args[0] instanceof Scalar;
        }

        $type = $scope->getType($args[0]);

        return ! $type->isIterableAtLeastOnce()->yes() && ! $type->isScalar()->yes() && ! $type->isNull()->yes();
    }

    private function enumClass(Expr $expr, ClassReflection|null $inClass, Scope|null $scope = null): string|null
    {
        $arg = $this->ruleCall($expr, $inClass, Enum::class, 'enum', $scope)[0] ?? null;

        if ($arg === null) {
            return null;
        }

        if ($scope !== null) {
            foreach ($this->typeHelper->constantStrings($scope->getType($arg)) as $class) {
                if ($this->reflectionProvider->hasClass($class)) {
                    return $this->reflectionProvider->getClass($class)->getName();
                }
            }

            return null;
        }

        if (! $arg instanceof ClassConstFetch || ! $arg->class instanceof Name || ! $arg->name instanceof Identifier || $arg->name->toString() !== 'class') {
            return null;
        }

        $class = $this->resolveName($arg->class, $inClass);

        return $this->reflectionProvider->hasClass($class) ? $class : null;
    }

    /** @return list<Type> */
    private function inValues(Expr $expr, ClassReflection|null $inClass, Scope|null $scope = null): array
    {
        $args = $this->ruleCall($expr, $inClass, In::class, 'in', $scope) ?? [];

        if ($args === []) {
            return [];
        }

        $values = [];

        foreach ($args as $arg) {
            if ($scope !== null) {
                $type      = $scope->getType($arg);
                $valueType = $type->isArray()->yes() ? $type->getIterableValueType() : $type;

                if (! $valueType->isConstantScalarValue()->yes()) {
                    $values[] = new MixedType();

                    continue;
                }

                foreach ($this->typeHelper->constantValues($type) as $value) {
                    $values[] = $value;
                }

                continue;
            }

            foreach ($this->constantScalars($arg) as $value) {
                $values[] = $value;
            }
        }

        return $values;
    }

    /**
     * The arguments of `Rule::$staticMethod()` or `new $objectClass()`, or
     * null when the expression builds neither.
     *
     * @param class-string $objectClass
     *
     * @return list<Expr>|null
     */
    private function ruleCall(Expr $expr, ClassReflection|null $inClass, string $objectClass, string $staticMethod, Scope|null $scope = null): array|null
    {
        if ($scope !== null) {
            return $this->scopedRuleCall($expr, $objectClass, $staticMethod, $scope);
        }

        if ($expr instanceof StaticCall) {
            if (! $expr->class instanceof Name || ! $expr->name instanceof Identifier) {
                return null;
            }

            if ($expr->name->toString() !== $staticMethod || ! $this->isClass($expr->class, $inClass, Rule::class)) {
                return null;
            }
        } elseif ($expr instanceof New_) {
            if (! $expr->class instanceof Name || ! $this->isClass($expr->class, $inClass, $objectClass)) {
                return null;
            }
        } else {
            return null;
        }

        return $this->callHelper->argValues($expr);
    }

    /**
     * @param class-string $objectClass
     *
     * @return list<Expr>|null
     */
    private function scopedRuleCall(Expr $expr, string $objectClass, string $staticMethod, Scope $scope): array|null
    {
        if ($expr instanceof StaticCall) {
            if ($this->callHelper->matchingNames($expr, $scope, $staticMethod) === [] || ! $this->callHelper->isCalledOn($expr, $scope, Rule::class)) {
                return null;
            }

            return $this->callHelper->argValues($expr);
        }

        if (! $expr instanceof New_ || ! $this->callHelper->isCalledOn($expr, $scope, $objectClass)) {
            return null;
        }

        return $this->callHelper->argValues($expr);
    }

    private function isClass(Name $name, ClassReflection|null $inClass, string $class): bool
    {
        $resolved = $this->resolveName($name, $inClass);

        return $this->reflectionProvider->hasClass($resolved)
            && $this->reflectionProvider->getClass($resolved)->is($class);
    }

    /** @return list<Type> */
    private function constantScalars(Expr $expr): array
    {
        if ($expr instanceof String_) {
            return [new ConstantStringType($expr->value)];
        }

        if ($expr instanceof Int_) {
            return [new ConstantIntegerType($expr->value)];
        }

        if (! $expr instanceof Array_) {
            return [new MixedType()];
        }

        $values = [];

        foreach ($expr->items as $item) {
            foreach ($this->constantScalars($item->value) as $value) {
                $values[] = $value;
            }
        }

        return $values;
    }

    private function intParam(string|null $value): int|null
    {
        if ($value === null || $value === '' || ! is_numeric($value) || str_contains($value, '.')) {
            return null;
        }

        return (int) $value;
    }

    private function resolveName(Name $name, ClassReflection|null $inClass): string
    {
        if ($name->isFullyQualified()) {
            return $name->toString();
        }

        $resolved = $name->getAttribute('resolvedName');

        if ($resolved instanceof Name) {
            return $resolved->toString();
        }

        $short = $name->toString();

        if ($this->reflectionProvider->hasClass($short)) {
            return $this->reflectionProvider->getClass($short)->getName();
        }

        if ($inClass === null) {
            return $short;
        }

        $namespaced = $inClass->getNativeReflection()->getNamespaceName();
        $candidate  = $namespaced === '' ? $short : $namespaced . '\\' . $short;

        return $this->reflectionProvider->hasClass($candidate)
            ? $this->reflectionProvider->getClass($candidate)->getName()
            : $short;
    }

    /** @param Tokens $tokens */
    private function valueType(array $tokens): Type
    {
        $names = $tokens['names'];

        if (array_intersect($names, ['file', 'image', 'mimes', 'mimetypes', 'extensions', 'dimensions']) !== []) {
            return new ObjectType(UploadedFile::class);
        }

        if ($tokens['in'] !== [] && ! in_array('array', $names, true)) {
            return TypeCombinator::union(...$tokens['in']);
        }

        if ($tokens['enum'] !== null) {
            return $this->enumBackingType($tokens['enum']);
        }

        if (in_array('integer', $names, true) || in_array('int', $names, true)) {
            $int = $tokens['min'] !== null || $tokens['max'] !== null
                ? IntegerRangeType::fromInterval($tokens['min'], $tokens['max'])
                : new IntegerType();

            return TypeCombinator::union(
                $int,
                TypeCombinator::intersect(new StringType(), new AccessoryNumericStringType()),
            );
        }

        if (in_array('numeric', $names, true)) {
            return TypeCombinator::union(
                new IntegerType(),
                new FloatType(),
                TypeCombinator::intersect(new StringType(), new AccessoryNumericStringType()),
            );
        }

        $booleans = $this->booleanValues($tokens);

        if ($booleans !== null) {
            return $booleans;
        }

        // With `array`, Laravel checks `in` against each item.
        $values = $tokens['in'];

        if ($values === [] && in_array('in', $names, true)) {
            $values[] = new ConstantStringType('');
        }

        $item = $this->arrayInItemType($values);

        if (in_array('list', $names, true)) {
            return TypeCombinator::intersect(
                new ArrayType(new IntegerType(), $item),
                new AccessoryArrayListType(),
            );
        }

        if (in_array('array', $names, true)) {
            return new ArrayType(
                TypeCombinator::union(new IntegerType(), new StringType()),
                $item,
            );
        }

        if (array_intersect($names, ['string', 'ascii', 'alpha', 'lowercase', 'uppercase', 'hex_color', 'timezone', 'url', 'uuid', 'ulid']) !== []) {
            return new StringType();
        }

        return new MixedType();
    }

    /** @param list<Type> $values */
    private function arrayInItemType(array $values): Type
    {
        if ($values === []) {
            return new MixedType();
        }

        $type = TypeCombinator::union(...$values);

        if (! $type->isConstantScalarValue()->yes()) {
            return new MixedType();
        }

        $types = [];

        foreach ($type->toString()->getConstantStrings() as $string) {
            $value   = $string->getValue();
            $types[] = $string;

            if (is_numeric($value)) {
                $integer = (int) $value;

                if ((string) $integer === $value) {
                    $types[] = new ConstantIntegerType($integer);
                }

                $types[] = new FloatType();
            } elseif (in_array($value, ['INF', '-INF', 'NAN'], true)) {
                $types[] = new ConstantFloatType(match ($value) {
                    'INF' => INF,
                    '-INF' => -INF,
                    'NAN' => NAN,
                });
            }

            if ($value === '1') {
                $types[] = new ConstantBooleanType(true);
            } elseif ($value === '') {
                $types[] = new ConstantBooleanType(false);
                $types[] = new NullType();
            }
        }

        return TypeCombinator::union(...$types);
    }

    /** @param Tokens $tokens */
    private function booleanValues(array $tokens): Type|null
    {
        $names = $tokens['names'];
        $sets  = [];

        if (in_array('boolean', $names, true) || in_array('bool', $names, true)) {
            $sets[] = $tokens['strict'] ? new BooleanType() : $this->constants([true, false, 0, 1, '0', '1']);
        }

        if (in_array('accepted', $names, true)) {
            $sets[] = $this->constants([true, 1, '1', 'yes', 'on', 'true']);
        }

        if (in_array('declined', $names, true)) {
            $sets[] = $this->constants([false, 0, '0', 'no', 'off', 'false']);
        }

        return $sets === [] ? null : TypeCombinator::intersect(...$sets);
    }

    /** @param list<bool|int|string> $values */
    private function constants(array $values): Type
    {
        return TypeCombinator::union(...array_map(ConstantTypeHelper::getTypeFromValue(...), $values));
    }

    private function enumBackingType(string $class): Type
    {
        if (! $this->reflectionProvider->hasClass($class)) {
            return new StringType();
        }

        $reflection = $this->reflectionProvider->getClass($class);

        if (! $reflection->isEnum()) {
            return new StringType();
        }

        $values = [];

        foreach ($reflection->getEnumCases() as $case) {
            $value = $case->getBackingValueType();

            if ($value === null) {
                continue;
            }

            $values[] = $value;

            foreach ($value->getConstantScalarValues() as $scalar) {
                if (! is_int($scalar)) {
                    continue;
                }

                $values[] = new ConstantStringType((string) $scalar);
            }
        }

        return $values === [] ? new StringType() : TypeCombinator::union(...$values);
    }

    /** @param Rules $rules */
    private function shape(array $rules): Type
    {
        return $this->shapeOf($rules['fields'], $rules['open'])['type'];
    }

    /**
     * @param  array<array-key, Field> $fields
     *
     * @return Shape
     */
    private function shapeOf(array $fields, bool $open): array
    {
        /** @var array<array-key, list<array{0: string, 1: Field}>> $groups */
        $groups = [];

        foreach ($fields as $path => $field) {
            $parts           = explode('.', (string) $path);
            $head            = array_shift($parts);
            $tail            = implode('.', $parts);
            $groups[$head][] = [$tail, $field];
        }

        $allKeepParent = true;
        $keepsList     = array_is_list($groups);

        if (array_key_exists('*', $groups)) {
            $element       = $this->groupType($groups['*'], $open, true);
            $allKeepParent = $element['keepsParent'];

            if (count($groups) === 1) {
                return [
                    'type' => new ArrayType(
                        TypeCombinator::union(new IntegerType(), new StringType()),
                        $element['type'],
                    ),
                    'anyKept' => false,
                    'allKeepParent' => $allKeepParent,
                    'keepsList' => $element['keptWhenSent'],
                ];
            }
        }

        $builder = ConstantArrayTypeBuilder::createEmpty();
        $anyKept = false;

        foreach ($groups as $key => $entries) {
            if ($key === '*') {
                continue;
            }

            $group         = $this->groupType($entries, $open);
            $anyKept       = $anyKept || $group['kept'];
            $allKeepParent = $allKeepParent && $group['keepsParent'];
            $keepsList     = $keepsList && $group['keptWhenSent'];
            $keyType       = is_int($key)
                ? new ConstantIntegerType($key)
                : new ConstantStringType($key);
            $builder->setOffsetValueType($keyType, $group['type'], ! $group['kept']);
        }

        if ($open) {
            $builder->makeUnsealed(new StringType(), new MixedType());
        }

        return [
            'type' => $builder->getArray(),
            'anyKept' => $anyKept,
            'allKeepParent' => $allKeepParent,
            'keepsList' => $keepsList,
        ];
    }

    /**
     * validated() keeps a key whose own rule is not stripped, and rebuilds a
     * stripped parent from the children it keeps. A child that applies a rule
     * without being kept therefore loses the parent: a named rule applies to
     * every parent, a `*` rule only to elements that exist, and an exclusion
     * removes its rules along with the key.
     *
     * @param  list<array{0: string, 1: Field}> $entries
     *
     * @return Group
     */
    private function groupType(array $entries, bool $open, bool $wildcard = false): array
    {
        $nested = [];
        $leaf   = null;

        foreach ($entries as [$tail, $field]) {
            if ($tail === '') {
                $leaf = $field;
                continue;
            }

            $nested[$tail] = $field;
        }

        if ($leaf === null) {
            $shape = $this->shapeOf($nested, $open);

            return [
                'type' => $shape['type'],
                'kept' => $shape['anyKept'],
                'keptWhenSent' => $shape['anyKept'],
                'keepsParent' => $shape['anyKept'] || $shape['allKeepParent'],
            ];
        }

        $shape = $nested === []
            ? ['type' => $leaf['type'], 'anyKept' => false, 'allKeepParent' => true, 'keepsList' => true]
            : $this->shapeOf($nested, $open);
        $type  = $nested === [] ? $leaf['type'] : $this->parentType($leaf, $shape);

        if ($leaf['nullable']) {
            $type = TypeCombinator::union($type, new NullType());
        }

        // A stripped key is rebuilt from the children it keeps, so it survives
        // only when one of them is kept, or when every child that is not kept
        // took its rule with it and left the parent whole.
        $keptWhenPresent = $shape['anyKept'] || ! $leaf['strippable'] || $shape['allKeepParent'];
        $kept            = $shape['anyKept'] || ($leaf['required'] && $keptWhenPresent);

        return [
            'type' => $type,
            'kept' => $kept && ! $leaf['excludable'],
            'keptWhenSent' => $keptWhenPresent && ! $leaf['excludable'],
            // A `*` entry says nothing about whether its parent was sent.
            'keepsParent' => $wildcard ? $keptWhenPresent : $kept,
        ];
    }

    /**
     * The child rules describe a parent only when it is an array. A parent
     * that accepts another value keeps it, unless a child has to exist.
     *
     * validated() builds a list again from the items it keeps, so a list that
     * can lose an item is not a list anymore. Laravel can also set the items
     * in another order, for example an empty item first. This is not checked.
     *
     * @param Field $parent
     * @param Shape $shape
     */
    private function parentType(array $parent, array $shape): Type
    {
        $own    = $parent['type'];
        $type   = $shape['type'];
        $isList = $shape['keepsList'] || (! $parent['strippable'] && ! $type->isList()->no());

        if ($isList && $own->isList()->yes()) {
            $type = TypeCombinator::intersect($type, new AccessoryArrayListType());
        }

        if ($shape['anyKept'] || $own instanceof MixedType) {
            return $type;
        }

        return $own->isArray()->no()
            ? $own
            : TypeCombinator::union($type, TypeCombinator::remove($own, new ArrayType(new MixedType(), new MixedType())));
    }

    /** @return array<string, Type> */
    private function topLevel(Type ...$shapes): array
    {
        $properties = [];

        foreach ($shapes as $shape) {
            foreach ($shape->getConstantArrays() as $array) {
                foreach ($array->getKeyTypes() as $i => $key) {
                    foreach ($key->getConstantStrings() as $string) {
                        $name              = $string->getValue();
                        $type              = $array->getValueTypes()[$i];
                        $properties[$name] = isset($properties[$name]) ? TypeCombinator::union($properties[$name], $type) : $type;
                    }
                }
            }
        }

        return $properties;
    }

    /** @return list<int|string> */
    private function paths(Expr $key, Scope|null $scope): array
    {
        $type = $scope?->getType($key)->toArrayKey();

        return $type !== null && $type->isConstantScalarValue()->yes()
            ? array_map(static fn ($v) => is_int($v) ? $v : (string) $v, $type->getConstantScalarValues())
            : [];
    }
}
