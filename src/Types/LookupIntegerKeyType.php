<?php

declare(strict_types=1);

namespace CalebDW\PhpstanLaravel\Types;

use PHPStan\Type\IntegerType;

final class LookupIntegerKeyType extends IntegerType
{
    use AcceptsOverlappingKeys;
}
