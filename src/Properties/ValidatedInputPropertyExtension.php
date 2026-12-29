<?php

declare(strict_types=1);

namespace CalebDW\PhpstanLaravel\Properties;

use CalebDW\PhpstanLaravel\Reflection\ModelPropertyReflection;
use Illuminate\Support\ValidatedInput;
use PHPStan\DependencyInjection\AutowiredService;
use PHPStan\Reflection\ClassReflection;
use PHPStan\Reflection\PropertiesClassReflectionExtension;
use PHPStan\Reflection\PropertyReflection;
use PHPStan\Type\Constant\ConstantStringType;
use PHPStan\Type\MixedType;
use PHPStan\Type\Type;
use PHPStan\Type\TypeCombinator;

use function assert;

#[AutowiredService]
final class ValidatedInputPropertyExtension implements PropertiesClassReflectionExtension
{
    public function hasProperty(ClassReflection $classReflection, string $propertyName): bool
    {
        return $this->propertyType($classReflection, $propertyName) !== null;
    }

    public function getProperty(ClassReflection $classReflection, string $propertyName): PropertyReflection
    {
        $type = $this->propertyType($classReflection, $propertyName);
        assert($type !== null);

        return new ModelPropertyReflection($classReflection, $type, new MixedType());
    }

    /** __get() returns null for a key that was not submitted. */
    private function propertyType(ClassReflection $classReflection, string $propertyName): Type|null
    {
        $data = $classReflection->getAncestorWithClassName(ValidatedInput::class)
            ?->getActiveTemplateTypeMap()
            ->getType('TData');

        if ($data === null) {
            return null;
        }

        $key    = new ConstantStringType($propertyName);
        $hasKey = $data->hasOffsetValueType($key);

        if ($hasKey->no()) {
            return null;
        }

        $type = $data->getOffsetValueType($key);

        return $hasKey->yes() ? $type : TypeCombinator::addNull($type);
    }
}
