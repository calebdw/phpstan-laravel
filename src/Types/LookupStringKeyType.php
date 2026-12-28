<?php

declare(strict_types=1);

namespace CalebDW\PhpstanLaravel\Types;

use PHPStan\Type\StringType;

final class LookupStringKeyType extends StringType
{
    use AcceptsOverlappingKeys;
}
