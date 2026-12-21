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

/**
 * @param Builder<User> $builder
 * @param non-falsy-string $nonFalsy
 * @param numeric-string $numeric
 * @param lowercase-string $lowercase
 * @param uppercase-string $uppercase
 * @param literal-string $literal
 * @param class-string $class
 * @param array<non-falsy-string, mixed> $nonFalsyKeys
 */
function unknownStrings(
    Builder $builder,
    User $user,
    string $nonFalsy,
    string $numeric,
    string $lowercase,
    string $uppercase,
    string $literal,
    string $class,
    array $nonFalsyKeys,
): void {
    $builder->where($nonFalsy, 'foo');
    $builder->where($numeric, 'foo');
    $builder->where($lowercase, 'foo');
    $builder->where($uppercase, 'foo');
    $builder->where($literal, 'foo');
    $builder->where($class, 'foo');
    $user->fill($nonFalsyKeys);
}
