<?php

declare(strict_types=1);

namespace MacroBodyInference;

use App\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;

use function PHPStan\Testing\assertType;

/**
 * @param Collection<int, User> $users
 * @param Collection<string, int> $numbers
 * @param Builder<User> $builder
 */
function test(Collection $users, Collection $numbers, Builder $builder): void
{
    assertType("'literal'", $users->bodyLiteral());
    assertType('App\User|null', $users->bodyFirst());
    assertType('Illuminate\Support\Collection<int, App\User>', $users->bodyTake());
    assertType('array<int, App\User>', $users->bodyArray());
    assertType('Illuminate\Support\Collection<int, int>', $users->bodyKeys());
    assertType('int|null', $numbers->bodyFirst());
    assertType('Illuminate\Support\Collection<string, int>', $numbers->bodyTake());
    assertType('App\User|null', $builder->bodyModel());
    assertType('Illuminate\Database\Eloquent\Builder<App\User>', $builder->bodyBuilder());
    assertType('mixed', $users->bodyRecursive(1));
    assertType('mixed', $users->bodyAmbiguousA());
    assertType('mixed', $users->bodyAmbiguousB());
    assertType('mixed', $users->bodyNested());
    assertType('int', $users->bodyFirstClass('abc'));
    assertType('array', $users->bodyCaptured());
}

/**
 * @template T
 * @extends Collection<int, T>
 */
class ValueCollection extends Collection {}

/** @param ValueCollection<User> $users */
function testCustomCollection(ValueCollection $users): void
{
    assertType('App\User|null', $users->bodyFirst());
    assertType('MacroBodyInference\ValueCollection<App\User>', $users->bodyTake());
}
