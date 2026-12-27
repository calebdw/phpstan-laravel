<?php

declare(strict_types=1);

namespace CalebDW\PhpstanLaravel\Types;

use Illuminate\Container\Container;
use Illuminate\Contracts\View\Factory;
use PHPStan\TrinaryLogic;
use PHPStan\Type\AcceptsResult;
use PHPStan\Type\CompoundType;
use PHPStan\Type\IsSuperTypeOfResult;
use PHPStan\Type\StringType;
use PHPStan\Type\Type;
use PHPStan\Type\VerbosityLevel;
use Throwable;

use function count;

/**
 * The custom 'view-string' type class. It's a subset of the string type. Every string that passes the
 * view()->exists($string) test is a valid view-string type.
 */
final class ViewStringType extends StringType
{
    public function describe(VerbosityLevel $level): string
    {
        return 'view-string';
    }

    public function accepts(Type $type, bool $strictTypes): AcceptsResult
    {
        if ($type instanceof CompoundType) {
            return $type->isAcceptedBy($this, $strictTypes);
        }

        $constantStrings = $type->getConstantStrings();

        if (count($constantStrings) === 1) {
            return new AcceptsResult($this->viewExists($constantStrings[0]->getValue()), []);
        }

        if ($type instanceof self) {
            return AcceptsResult::createYes();
        }

        if ($type->isString()->yes()) {
            return AcceptsResult::createMaybe();
        }

        return AcceptsResult::createNo();
    }

    public function isSuperTypeOf(Type $type): IsSuperTypeOfResult
    {
        $constantStrings = $type->getConstantStrings();

        if (count($constantStrings) === 1) {
            return new IsSuperTypeOfResult($this->viewExists($constantStrings[0]->getValue()), []);
        }

        if ($type instanceof self) {
            return IsSuperTypeOfResult::createYes();
        }

        if ($type->isString()->yes()) {
            return IsSuperTypeOfResult::createMaybe();
        }

        if ($type instanceof CompoundType) {
            return $type->isSubTypeOf($this);
        }

        return IsSuperTypeOfResult::createNo();
    }

    private function viewExists(string $name): TrinaryLogic
    {
        $container = Container::getInstance();

        if (! $container->bound(Factory::class)) {
            return TrinaryLogic::createMaybe();
        }

        try {
            $factory = $container->make(Factory::class);

            return TrinaryLogic::createFromBoolean($factory->exists($name));
        } catch (Throwable) {
            return TrinaryLogic::createMaybe();
        }
    }

    /** @param  mixed[] $properties */
    public static function __set_state(array $properties): Type
    {
        return new self();
    }
}
