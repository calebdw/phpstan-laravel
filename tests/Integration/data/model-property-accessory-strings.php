<?php

namespace ModelPropertyAccessoryStrings;

use App\User;
use Illuminate\Database\Eloquent\Builder;

/**
 * @param Builder<User> $builder
 * @param non-empty-string $nonEmptyColumn
 * @param 'users' $usersTable
 */
function test(Builder $builder, string $column, string $nonEmptyColumn, string $table, string $usersTable): void
{
    // A string whose value is unknown cannot be checked, so it is accepted,
    // also when PHPStan knows more about it than that it is a string.
    $builder->where($column, 'foo');
    $builder->where($nonEmptyColumn, 'foo');
    $builder->where("{$table}.name", 'foo');

    // A known value is still checked.
    $builder->where("{$usersTable}.name", 'foo');
    $builder->where("{$usersTable}.foo", 'foo');
    $builder->where('foo', 'foo');
}

/**
 * @param array<non-empty-string, mixed> $unknownKeys
 * @param array<'foo'|'name', mixed> $knownKeys
 */
function arrayKeys(User $user, array $unknownKeys, array $knownKeys): void
{
    $user->fill($unknownKeys);
    $user->fill($knownKeys);
}
