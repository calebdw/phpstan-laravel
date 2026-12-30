<?php

declare(strict_types=1);

namespace EloquentQualifyColumn;

use App\Account;
use App\Post;
use App\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

use function PHPStan\Testing\assertType;

/**
 * @param Builder<User> $users
 * @param 'name'|'email' $column
 */
function testQualifyColumn(User $user, Builder $users, Post $post, User|Account $either, Model $model, string $column, string $any): void {
    assertType("'users.name'", $user->qualifyColumn('name'));
    assertType("'users.name'", $users->qualifyColumn('name'));
    assertType("'users.name'", User::query()->qualifyColumn('name'));
    assertType("'accounts.name'", $user->accounts()->qualifyColumn('name'));
    assertType("'users.name'", $post->user()->qualifyColumn('name'));
    assertType("'users.email'|'users.name'", $user->qualifyColumn($column));
    assertType("'accounts.name'|'users.name'", $either->qualifyColumn('name'));

    // An already qualified column stays as it is, as at runtime.
    assertType("'posts.id'", $user->qualifyColumn('posts.id'));

    assertType('string', $user->qualifyColumn($any));
    assertType('string', $model->qualifyColumn('name'));
}

function testPluckQualifiedColumn(User $user): void {
    assertType('Illuminate\Support\Collection<int, string>', User::query()->pluck('users.name'));
    assertType('Illuminate\Support\Collection<int, string>', User::query()->pluck(User::query()->qualifyColumn('name')));
    assertType('Illuminate\Support\Collection<int, int<0, max>>', $user->accounts()->pluck($user->accounts()->qualifyColumn('id')));
    assertType('string|null', User::query()->value('users.name'));

    // Another table's column comes from a join the model cannot see.
    assertType('Illuminate\Support\Collection<int, mixed>', User::query()->pluck('accounts.name'));
}

/** @extends Builder<User> */
final class CustomQualifierBuilder extends Builder
{
    public function qualifyColumn($column): string
    {
        return 'custom.' . $column;
    }
}

/** @extends HasMany<Account, User> */
final class CustomQualifierRelation extends HasMany
{
    public function qualifyColumn($column): string
    {
        return 'custom.' . $column;
    }
}

final class CustomQualifierModel extends Model
{
    public function qualifyColumn($column): string
    {
        return 'custom.' . $column;
    }
}

function overrides(CustomQualifierBuilder $builder, CustomQualifierRelation $relation, CustomQualifierModel $model, User|CustomQualifierModel $models): void
{
    assertType('string', $builder->qualifyColumn('name'));
    assertType('string', $relation->qualifyColumn('name'));
    assertType('string', $model->qualifyColumn('name'));
    assertType('string', $models->qualifyColumn('name'));
    assertType('string', $model->newQuery()->qualifyColumn('name'));
}

final class CustomTableModel extends Model
{
    public function getTable(): string
    {
        return 'users';
    }
}

/**
 * @param Builder<User|Account> $models
 * @param 'users.name'|'users.email' $columns
 * @param 'users.name'|'accounts.name' $partlyKnown
 */
function additionalCases(CustomTableModel $custom, Builder $models, User $user, string $columns, string $partlyKnown): void
{
    assertType("'users.name'", $custom->qualifyColumn(column: 'name'));
    assertType("'users.name'", $custom->newQuery()->qualifyColumn('name'));
    assertType("'accounts.name'|'users.name'", $models->qualifyColumn('name'));
    assertType('Illuminate\Support\Collection<int, string>', User::query()->pluck($columns));
    assertType('Illuminate\Support\Collection<int, mixed>', User::query()->pluck($partlyKnown));
    assertType('Illuminate\Support\Collection<int, mixed>', $models->pluck('users.name'));
    assertType('Illuminate\Support\Collection<int, array>', User::query()->pluck('users.meta'));
    assertType('Illuminate\Support\Collection<int, bool>', User::query()->pluck('users.blocked'));
    assertType('Illuminate\Support\Collection<int, int>', User::query()->pluck('users.computed'));
    assertType('array|null', User::query()->value('users.meta'));
    assertType('array', User::query()->soleValue('users.meta'));
    assertType('array', User::query()->valueOrFail('users.meta'));
    assertType('Illuminate\Support\Collection<int, int<0, max>>', $user->accounts()->pluck('accounts.id', 'accounts.id'));
    assertType('int<0, max>|null', $user->accounts()->value('accounts.id'));
    assertType('string', User::query()->from('users as u')->qualifyColumn('name'));
    assertType('string', User::from('users as u')->qualifyColumn('name'));
    assertType('string', $user->setTable('other_users')->qualifyColumn('name'));

    // A callback or a method of the application can do the same.
    assertType('string', User::query()->tap(fn ($q) => $q->from('users as u'))->qualifyColumn('name'));
    assertType('string', User::query()->when(true, fn ($q) => $q->from('users as u'))->qualifyColumn('name'));
    assertType('string', User::query()->active()->qualifyColumn('name'));
    assertType('string', User::active()->qualifyColumn('name'));
    assertType("'users.name'", User::where('id', 1)->qualifyColumn('name'));
    assertType("'posts.name'", Post::query()->qualifyColumn('name'));
    assertType("'users.name'", User::query()->where(fn ($q) => $q->where('id', 1))->latest()->qualifyColumn('name'));
    assertType("'accounts.name'", $user->accounts()->where('id', 1)->qualifyColumn('name'));
}

/**
 * @param Builder<User> $builder
 * @param 'name'|'email' $column
 * @param array{first: 'id', second?: 'name'} $optional
 * @param array{'id'}|array{'name', 'email'} $arrays
 * @param array<string> $unknown
 * @param array{known: 'id', ...<string, string>} $open
 */
function qualifyColumns(User $user, Builder $builder, User|Account $models, Model $model, string $column, array $optional, array $arrays, array $unknown, array $open): void
{
    assertType("array{'users.id', 'users.name'}", $user->qualifyColumns(['id', 'name']));
    assertType("array{'users.id', 'users.name'}", $builder->qualifyColumns(['id', 'name']));
    assertType("array{'users.id', 'users.name'}", User::query()->qualifyColumns(['id', 'name']));
    assertType("array{'accounts.id', 'accounts.name'}", $user->accounts()->qualifyColumns(['id', 'name']));
    assertType("array{key: 'users.id', label: 'users.name'}", $user->qualifyColumns(['key' => 'id', 'label' => 'name']));
    assertType("array{2: 'users.id', 9: 'users.name'}", $user->qualifyColumns([2 => 'id', 9 => 'name']));
    assertType("array{'users.name'}", $user->qualifyColumns(columns: ['name']));
    assertType("array{'posts.id', 'users.*'}", $user->qualifyColumns(['posts.id', '*']));
    assertType("array{'users.email'|'users.name'}", $user->qualifyColumns([$column]));
    assertType("array{first: 'users.id', second?: 'users.name'}", $user->qualifyColumns($optional));
    assertType("array{'users.id'}|array{'users.name', 'users.email'}", $user->qualifyColumns($arrays));
    assertType("array{'accounts.id', 'accounts.name'}|array{'users.id', 'users.name'}", $models->qualifyColumns(['id', 'name']));
    assertType('array{}', $model->qualifyColumns([]));
    assertType('array', $model->qualifyColumns(['name']));
    assertType('array', $user->qualifyColumns($unknown));
    assertType('array', $user->qualifyColumns($open));
    assertType('array<string, mixed>', $builder->qualifyColumns($unknown));
    assertType('array<string, mixed>', $builder->from('users as u')->qualifyColumns(['id']));
}

final class CustomPluralQualifierModel extends Model
{
    /** @return array{custom: string} */
    public function qualifyColumns($columns): array
    {
        return ['custom' => 'fixed.name'];
    }
}

/** @extends Builder<User> */
final class CustomPluralQualifierBuilder extends Builder
{
    /** @return array{custom: string} */
    public function qualifyColumns($columns): array
    {
        return ['custom' => 'fixed.name'];
    }
}

/** @extends HasMany<Account, User> */
final class CustomPluralQualifierRelation extends HasMany
{
    /** @return array{custom: string} */
    public function qualifyColumns($columns): array
    {
        return ['custom' => 'fixed.name'];
    }
}

function pluralOverrides(CustomPluralQualifierModel $custom, CustomQualifierModel $model, CustomQualifierBuilder $builder, CustomPluralQualifierBuilder $customBuilder, CustomPluralQualifierRelation $customRelation): void
{
    assertType('array{custom: string}', $custom->qualifyColumns(['name']));
    assertType('array<string, mixed>', $custom->newQuery()->qualifyColumns(['name']));
    assertType('array', $model->qualifyColumns(['name']));
    assertType('array<string, mixed>', $builder->qualifyColumns(['name']));
    assertType('array{custom: string}', $customBuilder->qualifyColumns(['name']));
    assertType('array{custom: string}', $customRelation->qualifyColumns(['name']));
}
