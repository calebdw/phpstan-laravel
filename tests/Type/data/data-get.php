<?php

declare(strict_types=1);

namespace DataGet;

use App\User;
use ArrayAccess;
use Illuminate\Support\Collection;

use function PHPStan\Testing\assertType;

/**
 * @param  array{user: array{name: string, email?: string}}  $nested
 * @param  array<string, int>  $map
 * @param  list<array{name: string}>  $rows
 * @param  list<array{email?: string}>  $contacts
 * @param  array{a: list<array{b?: list<int>, c?: int}>}  $deep
 * @param  Collection<string, int|null>  $nullables
 * @param  array{a: list<int>|null}  $maybeList
 * @param  User  $user
 * @param  Collection<int, User>  $users
 * @param  'user.name'|'user.email'  $path
 * @param  list<string>  $names
 * @param  Collection<int, string>  $nameCollection
 * @param  Collection<string, int>  $stats
 * @param  array{items: list<array{name: string}>}  $items
 * @param  'name'|'email'  $field
 * @param  array<int, string|null>  $byId
 */
function test(
    array $nested,
    array $map,
    array $rows,
    array $contacts,
    array $deep,
    Collection $nullables,
    array $maybeList,
    User $user,
    Collection $users,
    string $path,
    array $names,
    Collection $nameCollection,
    Collection $stats,
    array $items,
    string $field,
    string|null $maybeKey,
    Dto $dto,
    array $byId,
    int $id,
    int|null $maybeId,
): void {
    assertType('array{user: array{name: string, email?: string}}', data_get($nested, null));
    assertType('string', data_get($nested, 'user.name'));
    assertType('string|null', data_get($nested, 'user.email'));
    assertType('5|string', data_get($nested, 'user.email', 5));
    assertType('5', data_get($nested, 'user.missing', 5));
    assertType('5', data_get($nested, 'user.missing', static fn () => 5));
    assertType('string', data_get($nested, ['user', 'name']));
    assertType('string|null', data_get($nested, $path));
    assertType('int|null', data_get($map, 'foo'));

    assertType('list<string>', data_get($rows, '*.name'));
    assertType('list<string|null>', data_get($contacts, '*.email', 5));
    assertType('string', data_get($user, 'name'));
    assertType('int|numeric-string|null', data_get($user, 'nullable_year'));
    assertType("'none'|int|numeric-string", data_get($user, 'nullable_year', 'none'));
    assertType('list<string>', data_get($users, '*.name'));

    assertType('list<int>', data_get($deep, 'a.*.b.*'));
    assertType("'d'|int|null", data_get($nullables, 'foo', 'd'));
    assertType('list<int>|null', data_get($maybeList, 'a.*'));

    assertType('string|null', data_get($names, '0'));
    assertType('string|null', data_get($names, 0));
    assertType('string|null', data_get($nameCollection, '0'));
    assertType('int|null', data_get($stats, 'map'));
    assertType('string|null', data_get($nested, ['user', $field]));
    assertType('string|null', data_get($items, ['items', 0, 'name']));
    assertType("'time'", data_get($nested, 'user.missing', 'time'));
    assertType('mixed', data_get($nested, $maybeKey));
    assertType('string', data_get($dto, 'name'));

    assertType('string|null', data_get($byId, $id));
    assertType('5|string|null', data_get($byId, $id, 5));
    assertType('string|null', data_get($names, $id));
    assertType('string|null', data_get($nameCollection, $id));
    assertType('array<int, string|null>|string|null', data_get($byId, $maybeId));
    assertType('null', data_get($nested, $id));
    assertType('mixed', data_get($user, $id));
}

class Dto
{
    public string $name = 'x';
}

/**
 * @param array{0: string, 2: int, 4?: bool} $shape
 * @param int<0, 2> $small
 * @param int<10, 20> $outside
 * @param non-empty-list<string> $names
 * @param array{items: list<array{name: string}>} $items
 * @param array{0: int, user: array{name: string}} $target
 * @param int|'user.name' $key
 * @param ArrayAccess<string, int> $offsets
 * @param ArrayAccess<int, string> $integerOffsets
 * @param Collection<string, int> $stats
 * @param list<list<array{name: string}>> $groups
 */
function integerPaths(
    array $shape,
    int $id,
    int $small,
    int $outside,
    array $names,
    array $items,
    array $target,
    int|string $key,
    ArrayAccess $offsets,
    ArrayAccess $integerOffsets,
    Collection $stats,
    array $groups,
): void {
    assertType('bool|int|string|null', data_get($shape, $id));
    assertType('int|string|null', data_get($shape, $small));
    assertType('null', data_get($shape, $outside));
    assertType('string|null', data_get($names, $id));
    assertType('5|string', data_get($names, $id, static fn () => 5));
    assertType('string|null', data_get($items, ['items', $id, 'name']));
    assertType('int|string|null', data_get($target, $key));
    assertType('int|null', data_get($offsets, $id));
    assertType('int|null', data_get($offsets, 0));
    assertType('string|null', data_get($integerOffsets, [$id]));
    assertType('mixed', data_get($integerOffsets, $id));
    assertType('list<string|null>', data_get($groups, ['*', $id, 'name'], 5));
    assertType('mixed', data_get($stats, $id));
}

/**
 * @param array<int, string>|Collection<int, int>|null|false $target
 * @param int|null $key
 */
function unionTargets(array|Collection|null|false $target, int $id, int|null $key): void
{
    assertType('int|string|null', data_get($target, $id));
    assertType('array<int, string>|Illuminate\Support\Collection<int, int>|int|string|false|null', data_get($target, $key));
    assertType('5', data_get(null, $id, 5));
}
