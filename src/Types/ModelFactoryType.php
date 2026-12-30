<?php

declare(strict_types=1);

namespace CalebDW\PhpstanLaravel\Types;

use PHPStan\Reflection\ClassReflection;
use PHPStan\TrinaryLogic;
use PHPStan\Type\IsSuperTypeOfResult;
use PHPStan\Type\ObjectType;
use PHPStan\Type\Type;

final class ModelFactoryType extends ObjectType
{
    private TrinaryLogic $isSingleModel;

    public function __construct(
        string $className,
        Type|null $subtractedType = null,
        ClassReflection|null $classReflection = null,
        TrinaryLogic|null $isSingleModel = null,
    ) {
        parent::__construct($className, $subtractedType, $classReflection);

        $this->isSingleModel = $isSingleModel ?? TrinaryLogic::createMaybe();
    }

    public function isSingleModel(): TrinaryLogic
    {
        return $this->isSingleModel;
    }

    /** PHPStan caches the methods of an object type under its description. */
    protected function describeAdditionalCacheKey(): string
    {
        return $this->isSingleModel->describe();
    }

    public function equals(Type $type): bool
    {
        return parent::equals($type) && $this->isSingleModel->equals(self::singleModelOf($type));
    }

    /**
     * factory() and factory(3) are never the same value: create() gives a
     * model on one and a collection on the other. A union has to keep both.
     */
    public function isSuperTypeOf(Type $type): IsSuperTypeOfResult
    {
        $result = parent::isSuperTypeOf($type);

        if ($result->no() || $this->isSingleModel->maybe()) {
            return $result;
        }

        $other = self::singleModelOf($type);

        return match (true) {
            $other->equals($this->isSingleModel) => $result,
            $other->maybe() => IsSuperTypeOfResult::createMaybe(),
            default => IsSuperTypeOfResult::createNo(),
        };
    }

    private static function singleModelOf(Type $type): TrinaryLogic
    {
        return $type instanceof self ? $type->isSingleModel : TrinaryLogic::createMaybe();
    }
}
