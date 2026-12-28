<?php

declare(strict_types=1);

namespace EloquentQualifyColumn;

use App\Account;
use App\Post;
use App\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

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
