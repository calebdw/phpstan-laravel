<?php

declare(strict_types=1);

namespace CalebDW\PhpstanLaravel\ReturnTypes\Methods;

use CalebDW\PhpstanLaravel\Support\CallHelper;
use CalebDW\PhpstanLaravel\Support\DynamicRelationHelper;
use CalebDW\PhpstanLaravel\Support\ModelOriginalHelper;
use CalebDW\PhpstanLaravel\Support\TypeHelper;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\Relation;
use PhpParser\Node\Expr\MethodCall;
use PHPStan\Analyser\Scope;
use PHPStan\DependencyInjection\AutowiredService;
use PHPStan\Reflection\ClassReflection;
use PHPStan\Reflection\MethodReflection;
use PHPStan\Reflection\ParametersAcceptorSelector;
use PHPStan\Type\DynamicMethodReturnTypeExtension;
use PHPStan\Type\ObjectType;
use PHPStan\Type\Type;
use PHPStan\Type\TypeCombinator;
use PHPStan\Type\TypeUtils;

use function in_array;
use function str_contains;

#[AutowiredService]
final class ModelOriginalExtension implements DynamicMethodReturnTypeExtension
{
    private ObjectType $relationType;

    public function __construct(
        private CallHelper $callHelper,
        private TypeHelper $typeHelper,
        private ModelOriginalHelper $modelOriginalHelper,
        private DynamicRelationHelper $dynamicRelationHelper,
    ) {
        $this->relationType = new ObjectType(Relation::class);
    }

    public function getClass(): string
    {
        return Model::class;
    }

    public function isMethodSupported(MethodReflection $methodReflection): bool
    {
        return in_array($methodReflection->getName(), ['getOriginal', 'getRawOriginal'], true);
    }

    public function getTypeFromMethodCall(MethodReflection $methodReflection, MethodCall $methodCall, Scope $scope): Type|null
    {
        $argument = $methodCall->getArg('key', 0);

        if ($argument === null) {
            return null;
        }

        $key = $scope->getType($argument->value);

        if (! $key->isString()->yes() || ! $key->isConstantScalarValue()->yes()) {
            return null;
        }

        $name        = $methodReflection->getName();
        $types       = [];
        $keys        = $this->typeHelper->constantStrings($key);
        $default     = $methodCall->getArg('default', 1);
        $defaultType = $default === null ? null : $this->typeHelper->valueOf($scope->getType($default->value), $scope);

        foreach ($keys as $column) {
            if ($column === '' || $column === '0' || str_contains($column, '.')) {
                return null;
            }
        }

        foreach (TypeUtils::flattenTypes($this->callHelper->receiverType($methodCall, $scope)) as $receiver) {
            if (! $receiver->hasMethod($name)->yes()) {
                return null;
            }

            $method = $receiver->getMethod($name, $scope);

            if ($method->getDeclaringClass()->getName() !== Model::class) {
                $types[] = ParametersAcceptorSelector::selectFromArgs(
                    $scope,
                    $methodCall->getArgs(),
                    $method->getVariants(),
                    $method->getNamedArgumentsVariants(),
                )->getReturnType();

                continue;
            }

            $classes = $receiver->getObjectClassReflections();

            if ($classes === []) {
                return null;
            }

            foreach ($keys as $column) {
                foreach ($classes as $class) {
                    $type = $name === 'getOriginal'
                        ? $this->getOriginalType($receiver, $class, $column, $scope)
                        : $this->modelOriginalHelper->storedType($class, $column);

                    if ($type === null) {
                        return null;
                    }

                    $types[] = $type;

                    if ($defaultType === null) {
                        continue;
                    }

                    $types[] = $name === 'getOriginal'
                        ? $this->modelOriginalHelper->defaultType($class, $column, $type, $defaultType)
                        : $defaultType;
                }
            }
        }

        return $types === [] ? null : TypeCombinator::union(...$types);
    }

    private function getOriginalType(Type $receiver, ClassReflection $class, string $column, Scope $scope): Type|null
    {
        if ($class->hasNativeProperty($column) || ! $receiver->hasInstanceProperty($column)->yes() || $this->isRelation($class, $column)) {
            return null;
        }

        $property = $receiver->getInstanceProperty($column, $scope);

        return $property->isPublic() ? $property->getReadableType() : null;
    }

    private function isRelation(ClassReflection $class, string $name): bool
    {
        if ($class->hasNativeMethod($name)) {
            $returnType = $class->getNativeMethod($name)->getVariants()[0]->getReturnType();

            return ! $this->relationType->isSuperTypeOf($returnType)->no();
        }

        return $this->dynamicRelationHelper->hasRelation($class, $name);
    }
}
