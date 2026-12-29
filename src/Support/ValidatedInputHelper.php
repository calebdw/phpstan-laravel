<?php

declare(strict_types=1);

namespace CalebDW\PhpstanLaravel\Support;

use Illuminate\Support\ValidatedInput;
use PHPStan\Analyser\Scope;
use PHPStan\DependencyInjection\AutowiredService;
use PHPStan\Reflection\ClassReflection;
use PHPStan\Type\Constant\ConstantStringType;
use PHPStan\Type\MixedType;
use PHPStan\Type\NeverType;
use PHPStan\Type\NullType;
use PHPStan\Type\Type;
use PHPStan\Type\TypeCombinator;

use function array_map;

#[AutowiredService]
final class ValidatedInputHelper
{
    private const array DEPENDENCIES = [
        'collect' => ['collect', 'data', 'input', 'all', 'only'],
        'except' => ['except', 'all'],
        'input' => ['input', 'all'],
        'merge' => ['merge', 'all'],
        'offsetGet' => ['offsetGet', 'input', 'all'],
        'only' => ['only', 'all'],
    ];

    public function __construct(private ColumnHelper $columnHelper)
    {
    }

    public function isNativeMethod(ClassReflection $class, string $method): bool
    {
        return $class->is(ValidatedInput::class)
            && $class->hasNativeMethod($method)
            && $class->getNativeMethod($method)->getDeclaringClass()->getName() === ValidatedInput::class;
    }

    public function supports(ClassReflection $class, string $method): bool
    {
        foreach (self::DEPENDENCIES[$method] as $dependency) {
            if (! $this->isNativeMethod($class, $dependency)) {
                return false;
            }
        }

        return true;
    }

    public function propertyType(ClassReflection $class, string $name, Scope|null $scope = null): Type|null
    {
        $ancestor = $class->getAncestorWithClassName(ValidatedInput::class);

        if ($ancestor === null) {
            return null;
        }

        foreach (['__get', 'input'] as $method) {
            if (! $this->isNativeMethod($class, $method)) {
                return TypeCombinator::union(...array_map(
                    static fn ($v) => $v->getReturnType(),
                    $class->getNativeMethod($method)->getVariants(),
                ));
            }
        }

        if (! $this->isNativeMethod($class, 'all')) {
            return new MixedType();
        }

        $data = $ancestor->getActiveTemplateTypeMap()->getType('TData');

        if ($data === null) {
            return null;
        }

        $key  = new ConstantStringType($name);
        $type = $this->columnHelper->dataGetType($data, $key, new NeverType(), $scope);

        return $type === null || $type instanceof NeverType
            ? null
            : $this->columnHelper->dataGetType($data, $key, new NullType(), $scope);
    }
}
