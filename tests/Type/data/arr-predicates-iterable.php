<?php

namespace ArrPredicates;

use Generator;
use Illuminate\Support\Arr;

use function PHPStan\Testing\assertType;

/** @param Generator<string, int> $scores */
function iterablePredicates(Generator $scores): void
{
    assertType('bool', Arr::every($scores, function ($v, $k) {
        assertType('int', $v);
        assertType('string', $k);

        return $v > 0;
    }));
}
