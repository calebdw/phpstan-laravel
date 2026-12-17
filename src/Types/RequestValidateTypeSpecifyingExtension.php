<?php

declare(strict_types=1);

namespace CalebDW\PhpstanLaravel\Types;

use CalebDW\PhpstanLaravel\Support\ValidationHelper;
use Illuminate\Http\Request;
use PhpParser\Node\Expr\MethodCall;
use PHPStan\Analyser\Scope;
use PHPStan\Analyser\SpecifiedTypes;
use PHPStan\Analyser\TypeSpecifier;
use PHPStan\Analyser\TypeSpecifierAwareExtension;
use PHPStan\Analyser\TypeSpecifierContext;
use PHPStan\DependencyInjection\AutowiredService;
use PHPStan\Reflection\MethodReflection;
use PHPStan\Type\IntersectionType;
use PHPStan\Type\MethodTypeSpecifyingExtension;
use PHPStan\Type\NeverType;
use PHPStan\Type\ObjectShapeType;
use PHPStan\Type\Type;
use PHPStan\Type\TypeCombinator;
use PHPStan\Type\TypeTraverser;
use PHPStan\Type\UnionType;

use function array_filter;
use function array_replace;
use function in_array;

use const ARRAY_FILTER_USE_KEY;

#[AutowiredService]
final class RequestValidateTypeSpecifyingExtension implements MethodTypeSpecifyingExtension, TypeSpecifierAwareExtension
{
    private TypeSpecifier $typeSpecifier;

    public function __construct(private ValidationHelper $validationHelper)
    {
    }

    public function getClass(): string
    {
        return Request::class;
    }

    public function isMethodSupported(MethodReflection $methodReflection, MethodCall $node, TypeSpecifierContext $context): bool
    {
        return $context->null() && in_array($methodReflection->getName(), ['validate', 'validateWithBag'], true);
    }

    public function specifyTypes(MethodReflection $methodReflection, MethodCall $node, Scope $scope, TypeSpecifierContext $context): SpecifiedTypes
    {
        $rules = $node->getArg(
            'rules',
            $methodReflection->getName() === 'validateWithBag' ? 1 : 0,
        );

        if ($rules === null) {
            return new SpecifiedTypes();
        }

        $shape = $this->validationHelper->shapeFromRulesExpr($rules->value, $scope, $node);

        if ($shape === null) {
            return new SpecifiedTypes();
        }

        $objectShape = $this->validationHelper->objectShape($shape);

        if ($objectShape === null) {
            return new SpecifiedTypes();
        }

        $request    = $scope->getType($node->var);
        $properties = array_filter(
            $objectShape->getProperties(),
            fn ($n) => ! $this->readsDeclaredProperty($request, (string) $n, $scope),
            ARRAY_FILTER_USE_KEY,
        );

        if ($properties === []) {
            return new SpecifiedTypes();
        }

        $validated = $this->withShape($request, new ObjectShapeType($properties, []));
        $specified = $this->typeSpecifier->create($node->var, $validated, TypeSpecifierContext::createTruthy(), $scope);

        // Nothing fits the types of both calls, for example after merge(), so this call wins.
        return TypeCombinator::intersect($request, $validated) instanceof NeverType
            ? $specified->setAlwaysOverwriteTypes()
            : $specified;
    }

    /** PHP calls __get(), which reads the input, only for a property the scope cannot read. */
    private function readsDeclaredProperty(Type $request, string $name, Scope $scope): bool
    {
        foreach ($request->getObjectClassReflections() as $class) {
            if (! $class->hasNativeProperty($name)) {
                continue;
            }

            $property = $class->getNativeProperty($name);

            if (! $property->isStatic() && $scope->canReadProperty($property)) {
                return true;
            }
        }

        return false;
    }

    /**
     * Object shapes with different properties exclude each other, so the shape
     * of an earlier call has to take in the properties of this one.
     */
    private function withShape(Type $request, ObjectShapeType $shape): Type
    {
        $joined = TypeTraverser::map($request, static function (Type $type, callable $traverse) use ($shape): Type {
            if ($type instanceof UnionType || $type instanceof IntersectionType) {
                return $traverse($type);
            }

            return $type instanceof ObjectShapeType
                ? new ObjectShapeType(array_replace($type->getProperties(), $shape->getProperties()), $type->getOptionalProperties())
                : $type;
        });

        return TypeCombinator::intersect($joined, $shape);
    }

    public function setTypeSpecifier(TypeSpecifier $typeSpecifier): void
    {
        $this->typeSpecifier = $typeSpecifier;
    }
}
