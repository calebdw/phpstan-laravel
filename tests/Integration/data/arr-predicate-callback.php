<?php

namespace ArrPredicateCallback;

use Illuminate\Support\Arr;

/** @param array<string, int> $scores */
function callbacks(array $scores): void
{
    Arr::every($scores, fn (string $v, int $k): bool => $v !== '' && $k > 0);
    Arr::some($scores, fn (int $v, string $k): bool => $v > 0 && $k !== '');
}
