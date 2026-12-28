<?php

declare(strict_types=1);

namespace CalebDW\PhpstanLaravel\Types;

use PHPStan\Type\AcceptsResult;
use PHPStan\Type\IsSuperTypeOfResult;
use PHPStan\Type\Type;
use PHPStan\Type\TypeUtils;
use PHPStan\Type\VerbosityLevel;

use function array_map;
use function sprintf;

/**
 * Accepts every key that may be one of the known keys, instead of only the
 * keys that certainly are.
 */
trait AcceptsOverlappingKeys
{
    /** @param Type $general int or string, which the keys are a part of */
    public function __construct(private Type $keys, private Type $general)
    {
        parent::__construct();
    }

    public function accepts(Type $type, bool $strictTypes): AcceptsResult
    {
        return AcceptsResult::extremeIdentity(...array_map(
            function (Type $member) use ($strictTypes): AcceptsResult {
                $result = $this->general->accepts($member, $strictTypes);

                if ($result->no() || ! $this->keys->isSuperTypeOf($member)->no()) {
                    return $result;
                }

                return AcceptsResult::createNo([
                    sprintf('The key %s can never match %s.', $member->describe(VerbosityLevel::value()), $this->keys->describe(VerbosityLevel::value())),
                ]);
            },
            TypeUtils::flattenTypes($type),
        ));
    }

    public function isSuperTypeOf(Type $type): IsSuperTypeOfResult
    {
        return IsSuperTypeOfResult::extremeIdentity(...array_map(
            fn (Type $member): IsSuperTypeOfResult => $this->keys->isSuperTypeOf($member)->no()
                ? IsSuperTypeOfResult::createNo()
                : $this->general->isSuperTypeOf($member),
            TypeUtils::flattenTypes($type),
        ));
    }

    public function equals(Type $type): bool
    {
        return $type instanceof self && $this->keys->equals($type->keys);
    }

    public function describe(VerbosityLevel $level): string
    {
        // A plain int or string would not tell why the key is rejected.
        return $this->keys->describe(VerbosityLevel::value());
    }
}
