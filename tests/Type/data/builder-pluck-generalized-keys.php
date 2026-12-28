<?php

declare(strict_types=1);

namespace BuilderPluckGeneralizedKeys;

use App\Address;
use App\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection as EloquentCollection;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Collection;

use function PHPStan\Testing\assertType;

/**
 * @param Builder<User> $users
 * @param Builder<Address> $addresses
 * @param HasMany<Address, User> $relation
 * @param class-string<Address> $class
 */
function keys(Builder $users, Builder $addresses, HasMany $relation, string $class, int $id, string $key): void
{
    assertType('Illuminate\Support\Collection<string, string>', $users->pluck('name', 'enum_status'));
    assertType('Illuminate\Support\Collection<string, string>', $users->pluck('name', 'set_flags'));
    assertType('Illuminate\Support\Collection<int, int<0, max>>', $addresses->pluck('id', 'numeric_enum'));
    assertType('Illuminate\Support\Collection<int|string, int<0, max>>', $addresses->pluck('id', 'mixed_enum'));
    assertType('Illuminate\Support\Collection<int|string, int<0, max>>', $addresses->pluck('id', 'nullable_numeric_enum'));
    assertType('Illuminate\Support\Collection<string, string>', $users->pluck('name', 'users.enum_status'));
    assertType('Illuminate\Support\Collection<int, int<0, max>>', $relation->pluck('id', 'numeric_enum'));
    assertType('Illuminate\Support\Collection<int, int<0, max>>', Address::pluck('id', 'numeric_enum'));
    assertType('Illuminate\Support\Collection<int, int<0, max>>', $class::pluck('id', 'numeric_enum'));

    assertType("Illuminate\Support\Collection<int, 'active'|'don\\'t know'|'inactive'>", $users->pluck('enum_status'));
    assertType("Illuminate\Support\Collection<int, '1'|'2'>", $addresses->pluck('numeric_enum'));
    assertType("Illuminate\Support\Collection<int|string, '1'|'2'|null>", $addresses->pluck('nullable_numeric_enum', 'nullable_numeric_enum'));

    assertType('string|null', $users->pluck('name', 'id')->get($id));
    assertType('string|null', $users->pluck('name', 'enum_status')->get($key));
    assertType('int<0, max>|null', $addresses->pluck('id', 'numeric_enum')->get($id));
}

/**
 * @param EloquentCollection<int, User> $users
 * @param Collection<int, array{state: 'active'|'inactive', id: int}> $rows
 */
function loadedCollections(EloquentCollection $users, Collection $rows): void
{
    assertType('Illuminate\Database\Eloquent\Collection<int<0, max>, App\User>', $users->keyBy('id'));
    assertType("Illuminate\Support\Collection<'active'|'inactive', int>", $rows->pluck('id', 'state'));
    assertType("Illuminate\Support\Collection<'active'|'inactive', array{state: 'active'|'inactive', id: int}>", $rows->keyBy('state'));
}

/**
 * @param Builder<User> $users
 *
 * @return Collection<string, string>
 */
function names(Builder $users, string $key): Collection
{
    $names = $users->pluck('name', 'enum_status');
    $names->get($key);

    return $names;
}

/**
 * @param Builder<User> $users
 *
 * @return Collection<int, string>
 */
function namesById(Builder $users, int $id): Collection
{
    $names = $users->pluck('name', 'id');
    $names->get($id);

    return $names;
}
