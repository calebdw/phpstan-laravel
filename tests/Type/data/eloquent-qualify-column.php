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
}
