<?php

declare(strict_types=1);

namespace CollectionFunctionNameKeys;

use Illuminate\Support\Arr;
use Illuminate\Support\Collection;

use function PHPStan\Testing\assertType;

/** @return array<string, string> */
function byInitial(string $name): array
{
    return [$name[0] => $name];
}

/**
 * Laravel reads a string argument of these methods as a key, never as a
 * callable, so a key that is also a PHP function name is still a key.
 *
 * @param  Collection<int, array{count: int, date: string, key: string, max: float}>  $rows
 * @param  array<int, array{count: int, date: string, key: string, max: float}>  $array
 * @param  Collection<int, string>  $names
 */
function test(Collection $rows, array $array, Collection $names): void
{
    assertType('int', $rows->sum('count'));
    assertType('float|null', $rows->max('max'));
    assertType('Illuminate\Support\Collection<int, string>', $rows->pluck('date'));
    assertType('Illuminate\Support\Collection<string, array{count: int, date: string, key: string, max: float}>', $rows->keyBy('key'));
    assertType('Illuminate\Support\Collection<string, Illuminate\Support\Collection<int, array{count: int, date: string, key: string, max: float}>>', $rows->groupBy('date'));
    assertType('Illuminate\Support\Collection<string, int>', $rows->countBy('date'));
    assertType('string|null', $rows->value('date'));
    assertType('list<string>', Arr::pluck($array, 'date'));

    // mapToGroups() takes a callable, so a function name stays a callback.
    assertType('Illuminate\Support\Collection<string, Illuminate\Support\Collection<int, string>>', $names->mapToGroups('CollectionFunctionNameKeys\byInitial'));
}
