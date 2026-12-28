<?php

declare(strict_types=1);

namespace CollectionAggregates;

use App\User;
use Illuminate\Database\Eloquent\Collection as EloquentCollection;
use Illuminate\Support\Collection;

use function PHPStan\Testing\assertType;

/**
 * @param  EloquentCollection<int, User>  $users
 * @param  Collection<int, array{price: int, name: string}>  $rows
 * @param  Collection<int, int>  $ints
 * @param  Collection<int, float>  $floats
 * @param  Collection<int, string>  $names
 * @param  Collection<int, float|int>  $numbers
 * @param  Collection<int, array{amount: numeric-string|null, qty: int|null}>  $nullables
 * @param  Collection<int, int|numeric-string>  $intsOrDecimals
 * @param  Collection<int, array{visits: int|numeric-string|null, total: float|int|string|null}>  $mixedRows
 * @param  Collection<int, int|bool>  $intsOrBools
 */
function test(
    EloquentCollection $users,
    Collection $rows,
    Collection $ints,
    Collection $floats,
    Collection $names,
    Collection $numbers,
    Collection $nullables,
    Collection $intsOrDecimals,
    Collection $mixedRows,
    Collection $intsOrBools,
): void {
    assertType('int', $ints->sum());
    assertType('float|int', $floats->sum());
    assertType('float|int', $numbers->sum());
    assertType('int', $users->sum('id'));
    assertType('int', $rows->sum('price'));
    assertType('int', $users->sum(fn ($u) => $u->id));

    // sum() reduces with `+` from int 0: it is never null, never a string,
    // and null items count as zero.
    assertType('float|int', $names->sum());
    assertType('float|int', $nullables->sum('amount'));
    assertType('int', $nullables->sum('qty'));

    // A union of ints, floats and strings (an int count on one driver, a
    // decimal string on another) sums to int|float too.
    assertType('float|int', $intsOrDecimals->sum());
    assertType('float|int', $mixedRows->sum('visits'));
    assertType('float|int', $mixedRows->sum('total'));
    assertType('mixed', $intsOrBools->sum());
    assertType('float|int', $nullables->sum(fn ($r) => $r['amount']));

    assertType('int<0, max>|null', $users->min('id'));
    assertType('string|null', $users->max('email'));
    assertType('int|null', $rows->min('price'));
    assertType('string|null', $rows->max('name'));
    assertType('int<0, max>|null', $users->min(fn ($u) => $u->id));

    assertType('float|int|null', $ints->avg());
    assertType('float|int|null', $ints->average());
    assertType('float|null', $floats->avg());
    assertType('float|int|null', $users->avg('id'));
    assertType('float|int|null', $users->avg(fn ($u) => $u->id));
    assertType('float|int|null', $rows->average('price'));

    assertType('float|int|null', $ints->median());
    assertType('float|null', $floats->median());
    assertType('float|int<0, max>|null', $users->median('id'));
    assertType('float|int|null', $rows->median('price'));

    assertType('list<int>|null', $ints->mode());
    assertType('list<string>|null', $names->mode());
    assertType('list<int<0, max>>|null', $users->mode('id'));
    assertType('list<string>|null', $users->mode('email'));
    assertType('list<string>|null', $rows->mode('name'));
}
