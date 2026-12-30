<?php

declare(strict_types=1);

namespace CalebDW\PhpstanLaravel\ReturnTypes\Methods;

use CalebDW\PhpstanLaravel\Support\CallHelper;
use CalebDW\PhpstanLaravel\Support\ColumnHelper;
use CalebDW\PhpstanLaravel\Support\ValidatedInputHelper;
use CalebDW\PhpstanLaravel\Support\ValidationHelper;
use Illuminate\Support\ValidatedInput;
use PhpParser\Node\Arg;
use PhpParser\Node\Expr;
use PhpParser\Node\Expr\FuncCall;
use PhpParser\Node\Expr\MethodCall;
use PhpParser\Node\Name\FullyQualified;
use PHPStan\Analyser\Scope;
use PHPStan\DependencyInjection\AutowiredService;
use PHPStan\Node\Expr\TypeExpr;
use PHPStan\Reflection\MethodReflection;
use PHPStan\TrinaryLogic;
use PHPStan\Type\Constant\ConstantStringType;
use PHPStan\Type\DynamicMethodReturnTypeExtension;
use PHPStan\Type\Generic\GenericObjectType;
use PHPStan\Type\Type;
use PHPStan\Type\TypeCombinator;
use PHPStan\Type\TypeUtils;

use function array_filter;
use function array_map;
use function array_values;
use function count;
use function in_array;
use function strpbrk;

#[AutowiredService]
final class ValidatedInputExtension implements DynamicMethodReturnTypeExtension
{
    public function __construct(
        private ColumnHelper $columnHelper,
        private ValidationHelper $validationHelper,
        private ValidatedInputHelper $validatedInputHelper,
        private CallHelper $callHelper,
    ) {
    }

    public function getClass(): string
    {
        return ValidatedInput::class;
    }

    public function isMethodSupported(MethodReflection $methodReflection): bool
    {
        return in_array($methodReflection->getName(), ['collect', 'except', 'input', 'merge', 'offsetGet', 'only'], true);
    }

    public function getTypeFromMethodCall(MethodReflection $methodReflection, MethodCall $methodCall, Scope $scope): Type|null
    {
        $name  = $methodReflection->getName();
        $types = [];

        foreach (TypeUtils::flattenTypes(TypeCombinator::removeNull($scope->getType($methodCall->var))) as $calledOn) {
            if (! $calledOn->hasMethod($name)->yes()) {
                return null;
            }

            $method  = $calledOn->getMethod($name, $scope);
            $type    = $this->callHelper->returnType($method, $methodCall, $scope);
            $data    = $calledOn->getTemplateType(ValidatedInput::class, 'TData');
            $classes = $calledOn->getObjectClassReflections();
            $native  = $classes !== [];

            foreach ($classes as $class) {
                $native = $native && $this->validatedInputHelper->supports($class, $name);
            }

            if ($native && $data->isConstantArray()->yes()) {
                $type = (match ($name) {
                    'collect' => $this->collect($data, $methodCall, $scope),
                    'except' => $this->except($data, $methodCall->getArgs(), $scope),
                    'merge' => $this->merge($calledOn, $data, $methodCall, $scope),
                    'only' => $this->only($data, $methodCall->getArgs(), $scope),
                    default => $this->input($data, $methodCall, $scope),
                }) ?? $type;
            } elseif ($name === 'offsetGet' && $this->validatedInputHelper->isNativeMethod($method->getDeclaringClass(), $name)) {
                $type = $scope->getType(new MethodCall(new TypeExpr($calledOn), 'input', $methodCall->getArgs()));
            }

            $types[] = $type;
        }

        return $types === [] ? null : TypeCombinator::union(...$types);
    }

    private function input(Type $data, MethodCall $methodCall, Scope $scope): Type|null
    {
        $key = $methodCall->getArg('key', 0);

        return $key === null
            ? $data
            : $this->columnHelper->dataGet($data, $scope->getType($key->value), $methodCall->getArg('default', 1), $scope);
    }

    private function collect(Type $data, MethodCall $methodCall, Scope $scope): Type|null
    {
        $key     = $methodCall->getArg('key', 0);
        $isArray = $key === null ? TrinaryLogic::createNo() : $scope->getType($key->value)->isArray();
        $items   = match (true) {
            $isArray->maybe() => null,
            $isArray->yes() => $this->only($data, $methodCall->getArgs(), $scope),
            default => $this->input($data, $methodCall, $scope),
        };

        return $items === null ? null : $this->call('collect', $scope, new TypeExpr($items));
    }

    /** @param array<Arg> $args */
    private function only(Type $data, array $args, Scope $scope): Type|null
    {
        $keyLists = $this->keyLists($args, $scope);

        if ($keyLists === null) {
            return null;
        }

        $types = [];

        foreach ($keyLists as $keys) {
            $types[] = $this->validationHelper->pick($data, array_values(array_filter(
                $keys,
                static fn ($k) => ! $data->hasOffsetValueType(new ConstantStringType($k))->no(),
            )));
        }

        return TypeCombinator::union(...$types);
    }

    /** @param array<Arg> $args */
    private function except(Type $data, array $args, Scope $scope): Type|null
    {
        $keyLists = $this->keyLists($args, $scope);

        if ($keyLists === null) {
            return null;
        }

        $types = [];

        foreach ($keyLists as $keys) {
            $type = $data;

            foreach ($keys as $key) {
                $type = $type->unsetOffset(new ConstantStringType($key));
            }

            $types[] = $type;
        }

        return TypeCombinator::union(...$types);
    }

    private function merge(Type $calledOn, Type $data, MethodCall $methodCall, Scope $scope): Type|null
    {
        $items = $methodCall->getArg('items', 0);

        // A subclass can have templates of its own, so only the class itself is rebuilt.
        if ($items === null || $calledOn->getObjectClassNames() !== [ValidatedInput::class]) {
            return null;
        }

        return new GenericObjectType(ValidatedInput::class, [
            $this->call('array_merge', $scope, new TypeExpr($data), $items->value),
        ]);
    }

    private function call(string $function, Scope $scope, Expr ...$args): Type
    {
        return $scope->getType(new FuncCall(
            new FullyQualified($function),
            array_map(static fn ($e) => new Arg($e), array_values($args)),
        ));
    }

    /**
     * The keys only() and except() read, for each array the arguments can be.
     * Null when a key is not known, or when it is a path into a nested array.
     *
     * @param array<Arg> $args
     *
     * @return non-empty-list<list<string>>|null
     */
    private function keyLists(array $args, Scope $scope): array|null
    {
        if ($args === []) {
            return null;
        }

        $first = $scope->getType($args[0]->value);

        if (! $first->isArray()->no()) {
            $arrays = $args[0]->unpack || ! $first->isConstantArray()->yes() ? [] : $first->getConstantArrays();
            $lists  = [];

            foreach ($arrays as $array) {
                foreach ($array->getAllArrays() as $alternative) {
                    $lists[] = $alternative->getValueTypes();
                }
            }
        } else {
            $lists = [[]];

            foreach ($args as $arg) {
                if ($arg->unpack) {
                    return null;
                }

                $lists[0][] = $scope->getType($arg->value);
            }
        }

        $keyLists = [];

        foreach ($lists as $types) {
            $keys = [];

            foreach ($types as $type) {
                $strings = $type->getConstantStrings();

                if (count($strings) !== 1 || ! $type->isString()->yes() || strpbrk($strings[0]->getValue(), '.*') !== false) {
                    return null;
                }

                $keys[] = $strings[0]->getValue();
            }

            $keyLists[] = $keys;
        }

        return $keyLists === [] ? null : $keyLists;
    }
}
