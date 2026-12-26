<?php

declare(strict_types=1);

namespace EloquentBuilderMinMax;

use App\Account;
use App\Post;
use App\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\DB;

use function PHPStan\Testing\assertType;

/** @param Builder<User> $users */
function test(Builder $users): void
{
    assertType('int<0, max>|null', $users->max('id'));
    assertType('int<0, max>|null', $users->min('id'));
    assertType('string|null', $users->max('name'));
    assertType('string|null', User::query()->where('id', 1)->max('email'));
    assertType("'active'|'don\'t know'|'inactive'|null", $users->min('enum_status'));
    assertType('string|null', $users->max('set_flags'));
}

/**
 * No model is hydrated, so the value has the type of the column, not of the
 * cast or the accessor.
 *
 * @param Builder<User> $users
 */
function testCasts(Builder $users): void
{
    assertType('string|null', $users->max('created_at'));
    assertType('string|null', $users->max('email_verified_at'));
    assertType('string|null', $users->max('immutable_datetime'));
    assertType('string|null', $users->max('backed_enum'));
    assertType('string|null', $users->max('meta'));
    assertType('int|null', $users->max('int'));
    assertType('int|null', $users->max('blocked'));
    assertType('float|int|numeric-string|null', $users->max('decimal'));
    assertType('float|int|numeric-string|null', $users->max('float'));
}

/**
 * @param Builder<User>         $users
 * @param Builder<User|Account> $usersOrAccounts
 * @param Builder<Model>        $models
 * @param 'id'|'name'           $known
 * @param 'id'|'total'          $partlyKnown
 */
function testColumns(Builder $users, Builder $usersOrAccounts, Builder $models, string $known, string $partlyKnown, string $unknown): void
{
    assertType('int<0, max>|string|null', $users->max($known));
    assertType('int<0, max>|null', $usersOrAccounts->max('id'));

    assertType('mixed', $users->max($partlyKnown));
    assertType('mixed', $users->max($unknown));
    assertType('mixed', $users->max('total'));
    assertType('mixed', $users->max('unknown_column'));
    assertType('mixed', $users->max(DB::raw('id')));
    assertType('mixed', $models->max('name'));
}

/** @param HasMany<Account, User> $accounts */
function testRelations(User $user, Post $post, HasMany $accounts): void
{
    assertType('int<0, max>|null', $user->accounts()->max('id'));
    assertType('string|null', $user->accounts()->where('active', true)->min('name'));
    assertType('string|null', $post->user()->max('name'));
    assertType('string|null', $post->users()->max('email_verified_at'));
    assertType('int<0, max>|null', $accounts->max('id'));
}

/**
 * @template TModel of User
 *
 * @param Builder<TModel> $builder
 */
function testTemplate(Builder $builder): void
{
    assertType('int<0, max>|null', $builder->max('id'));
}

/** @extends Builder<User> */
class DeclaresMax extends Builder
{
    /** @param string $column */
    public function max($column): mixed
    {
        return $column;
    }
}

function testDeclaredMethod(DeclaresMax $builder): void
{
    assertType('mixed', $builder->max('id'));
    assertType('int<0, max>|null', $builder->min('id'));
}
