<?php

declare(strict_types=1);

namespace CalebDW\PhpstanLaravel\Properties;

use CalebDW\PhpstanLaravel\Reflection\ModelPropertyReflection;
use CalebDW\PhpstanLaravel\Support\ValidatedInputHelper;
use Illuminate\Support\ValidatedInput;
use PhpParser\Node\Expr;
use PhpParser\Node\Expr\NullsafePropertyFetch;
use PhpParser\Node\Expr\PropertyFetch;
use PhpParser\Node\Identifier;
use PHPStan\Analyser\Scope;
use PHPStan\DependencyInjection\AutowiredService;
use PHPStan\Reflection\ClassReflection;
use PHPStan\Reflection\PropertiesClassReflectionExtension;
use PHPStan\Reflection\PropertyReflection;
use PHPStan\Type\ExpressionTypeResolverExtension;
use PHPStan\Type\MixedType;
use PHPStan\Type\ObjectType;
use PHPStan\Type\Type;
use PHPStan\Type\TypeCombinator;
use PHPStan\Type\TypeUtils;

use function assert;

#[AutowiredService]
final class ValidatedInputPropertyExtension implements PropertiesClassReflectionExtension, ExpressionTypeResolverExtension
{
    private ObjectType $validatedInputType;

    public function __construct(private ValidatedInputHelper $validatedInputHelper)
    {
        $this->validatedInputType = new ObjectType(ValidatedInput::class);
    }

    public function hasProperty(ClassReflection $classReflection, string $propertyName): bool
    {
        return $this->validatedInputHelper->propertyType($classReflection, $propertyName) !== null;
    }

    public function getProperty(ClassReflection $classReflection, string $propertyName): PropertyReflection
    {
        $type = $this->validatedInputHelper->propertyType($classReflection, $propertyName);
        assert($type !== null);

        return new ModelPropertyReflection($classReflection, $type, new MixedType());
    }

    public function getType(Expr $expr, Scope $scope): Type|null
    {
        if (! $expr instanceof PropertyFetch && ! $expr instanceof NullsafePropertyFetch) {
            return null;
        }

        $calledOn = $scope->getType($expr->var);
        $receiver = $expr instanceof NullsafePropertyFetch ? TypeCombinator::removeNull($calledOn) : $calledOn;

        if (! $receiver->isObject()->yes() || ! $this->validatedInputType->isSuperTypeOf($receiver)->yes()) {
            return null;
        }

        if ($expr->name instanceof Identifier) {
            $names = [$expr->name->toString()];
        } else {
            $name = $scope->getType($expr->name);

            if (! $name->isString()->yes() || ! $name->isConstantScalarValue()->yes()) {
                return null;
            }

            $names = [];

            foreach ($name->getConstantStrings() as $string) {
                $names[] = $string->getValue();
            }
        }

        $types = [];

        foreach (TypeUtils::flattenTypes($receiver) as $member) {
            foreach ($member->getObjectClassReflections() as $class) {
                foreach ($names as $name) {
                    if ($class->hasNativeProperty($name)) {
                        $property = $class->getNativeProperty($name);

                        if (! $property->isStatic() && $scope->canReadProperty($property)) {
                            return null;
                        }
                    }

                    $type = $this->validatedInputHelper->propertyType($class, $name, $scope);

                    if ($type === null) {
                        return null;
                    }

                    $types[] = $type;
                }
            }
        }

        if ($types === []) {
            return null;
        }

        $type = TypeCombinator::union(...$types);

        return $expr instanceof NullsafePropertyFetch && ! $calledOn->isNull()->no()
            ? TypeCombinator::addNull($type)
            : $type;
    }
}
