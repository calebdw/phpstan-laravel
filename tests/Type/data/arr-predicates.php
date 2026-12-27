<?php

namespace ArrPredicates;

use App\User;
use Illuminate\Support\Arr;

use function PHPStan\Testing\assertType;

/**
 * @param array<string, int> $scores
 * @param list<User> $users
 */
function predicates(array $scores, array $users): void
{
    assertType('bool', Arr::every($scores, function ($v, $k) {
        assertType('int', $v);
        assertType('string', $k);

        return $v > 0;
    }));
    assertType('bool', Arr::some($users, function ($v, $k) {
        assertType('App\User', $v);
        assertType('int<0, max>', $k);

        return $v->email !== '';
    }));
}
