<?php

declare(strict_types=1);

namespace CalebDW\PhpstanLaravel\Properties;

use CalebDW\PhpstanLaravel\Reflection\ModelPropertyReflection;
use CalebDW\PhpstanLaravel\Support\ValidationHelper;
use PHPStan\DependencyInjection\AutowiredService;
use PHPStan\Reflection\ClassReflection;
use PHPStan\Reflection\PropertiesClassReflectionExtension;
use PHPStan\Reflection\PropertyReflection;

use function assert;

#[AutowiredService]
final class FormRequestPropertyExtension implements PropertiesClassReflectionExtension
{
    public function __construct(private ValidationHelper $validationHelper)
    {
    }

    public function hasProperty(ClassReflection $classReflection, string $propertyName): bool
    {
        return $this->validationHelper->propertyType($classReflection, $propertyName) !== null;
    }

    public function getProperty(ClassReflection $classReflection, string $propertyName): PropertyReflection
    {
        // The helper keeps the types, because the type of a property can change until the shape is finished.
        $type = $this->validationHelper->propertyType($classReflection, $propertyName);
        assert($type !== null);

        return new ModelPropertyReflection($classReflection, $type, $type);
    }
}
