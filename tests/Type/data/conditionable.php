<?php

namespace ConditionableStubs;

use App\Post;
use App\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Traits\Conditionable;

use function PHPStan\Testing\assertType;

class Foo
{
    use Conditionable;
}

/** @param Builder<User> $query */
function test(Foo $foo, User $user, Builder $query): void
{
    assertType('ConditionableStubs\Foo', $foo->when(true, function (Foo $foo) {
        // do nothing
    }));

    assertType('ConditionableStubs\Foo', $foo->when(true, function (Foo $foo) {
        return null;
    }));

    assertType('ConditionableStubs\Foo|int<0, max>', $foo->when(true, function (Foo $foo): int {
        return rand();
    }));

    // Test to make sure the callback has a non-null value.
    $foo->when(User::first(), function (Foo $foo, $user): void {
        assertType(User::class, $user);
    });

    assertType('ConditionableStubs\Foo', $foo->unless(true, function (Foo $foo) {
        // do nothing
    }));

    assertType('ConditionableStubs\Foo', $foo->unless(true, function (Foo $foo) {
        return null;
    }));

    assertType('ConditionableStubs\Foo|int<0, max>', $foo->unless(true, function (Foo $foo): int {
        return rand();
    }));

    assertType('Illuminate\Database\Eloquent\Builder<App\User>', $query->when(true, static function (Builder $query): Builder {
        /** @phpstan-var Builder<User> $query */
        return $query->whereNull('name');
    }));

    // when()/unless() on relations should return the relation type, not the builder type
    assertType('Illuminate\Database\Eloquent\Relations\HasMany<App\Account, App\User>', $user->accounts()->when(true, fn ($q) => $q));
    assertType('Illuminate\Database\Eloquent\Relations\HasMany<App\Account, App\User>', $user->accounts()->unless(false, fn ($q) => $q));
    assertType("Illuminate\Database\Eloquent\Relations\BelongsToMany<App\Role, App\User, Illuminate\Database\Eloquent\Relations\Pivot, 'pivot'>", $user->roles()->when(true, fn ($q) => $q));

    // when() on a relation with a custom builder model should still return the relation type
    assertType("Illuminate\Database\Eloquent\Relations\BelongsToMany<App\Post, App\User, Illuminate\Database\Eloquent\Relations\Pivot, 'pivot'>", $user->posts()->when(true, fn ($q) => $q));
}

function relationReturns(User $user, bool $condition): void
{
    assertType('Illuminate\Database\Eloquent\Relations\HasMany<App\Account, App\User>', $user->accounts()->when($condition, fn ($q) => $q->where('active', 1)));
    assertType('Illuminate\Database\Eloquent\Relations\HasMany<App\Account, App\User>', $user->accounts()->unless($condition, fn ($q) => $q->where('active', 1)));
    assertType('Illuminate\Database\Eloquent\Relations\HasMany<App\Account, App\User>|int<0, max>', $user->accounts()->when($condition, fn ($q) => $q->count()));
    assertType('Illuminate\Database\Eloquent\Relations\HasMany<App\Account, App\User>|int<0, max>', $user->accounts()->unless($condition, fn ($q) => $q->count()));
    assertType('Illuminate\Database\Eloquent\Builder<App\User>|Illuminate\Database\Eloquent\Relations\HasMany<App\Account, App\User>', $user->accounts()->when($condition, fn ($q) => User::query()));
    assertType('Illuminate\Database\Eloquent\Builder<App\Account>|Illuminate\Database\Eloquent\Relations\HasMany<App\Account, App\User>', $user->accounts()->when($condition, fn ($q) => \App\Account::query()));
    assertType('Illuminate\Database\Eloquent\Relations\HasMany<App\Account, App\User>', $user->accounts()->when($condition, function ($q): void {
        $q->where('active', 1);
    }));
    assertType('Illuminate\Database\Eloquent\Relations\HasMany<App\Account, App\User>', $user->accounts()->unless($condition, function ($q): void {
        $q->where('active', 1);
    }));
    assertType('Illuminate\Database\Eloquent\Relations\HasMany<App\Account, App\User>', $user->accounts()->when($condition, fn ($q) => null));
    assertType("Illuminate\Database\Eloquent\Relations\BelongsToMany<App\Post, App\User, Illuminate\Database\Eloquent\Relations\Pivot, 'pivot'>", $user->posts()->when($condition, function ($q): void {
        $q->where('active', 1);
    }));
    assertType('Illuminate\Database\Eloquent\Relations\HasMany<App\Account, App\User>|int<0, max>', $user->accounts()->when($condition, fn ($q) => $q, fn ($q) => $q->count()));
    assertType('Illuminate\Database\Eloquent\Relations\HasMany<App\Account, App\User>', $user->accounts()->tap(fn ($q) => $q->where('active', 1)));
}

function callbackResults(Foo $foo, bool $condition, int|null $nullable): void
{
    assertType('ConditionableStubs\Foo|int', $foo->when($condition, fn ($f) => $nullable));
    assertType('ConditionableStubs\Foo|int', $foo->unless($condition, fn ($f) => $nullable));
    assertType("'foo'|ConditionableStubs\Foo", $foo->when($condition, fn ($f) => null, fn ($f) => 'foo'));
    assertType("'foo'|ConditionableStubs\Foo", $foo->unless($condition, fn ($f) => null, fn ($f) => 'foo'));
}

/** @param Builder<User> $query */
function builderReturns(Builder $query, bool $condition): void
{
    assertType('Illuminate\Database\Eloquent\Builder<App\User>|int<0, max>', $query->when($condition, fn ($q) => $q->count()));
    assertType('Illuminate\Database\Eloquent\Builder<App\User>|Illuminate\Database\Eloquent\Collection<int, App\User>', $query->when($condition, fn ($q) => $q->get()));
    assertType('Illuminate\Database\Eloquent\Builder<App\User>|Illuminate\Database\Eloquent\Collection<int, App\User>', $query->unless($condition, fn ($q) => $q->get()));
}

function staticModelReturns(bool $condition): void
{
    assertType('Illuminate\Database\Eloquent\Builder<App\User>', User::when($condition, function ($q): void {
        $q->where('active', 1);
    }));
    assertType('Illuminate\Database\Eloquent\Builder<App\User>', User::when($condition, fn ($q) => $q->where('active', 1)));
    assertType('Illuminate\Database\Eloquent\Builder<App\User>', User::unless($condition, fn ($q) => $q->where('active', 1)));
    assertType('Illuminate\Database\Eloquent\Builder<App\User>|int<0, max>', User::when($condition, fn ($q) => $q->count()));
    assertType('Illuminate\Database\Eloquent\Builder<App\User>|Illuminate\Database\Eloquent\Collection<int, App\User>', User::when($condition, fn ($q) => $q->get()));
    assertType('App\PostBuilder<App\Post>', Post::when($condition, fn ($q) => $q->where('active', 1)));
    assertType('App\PostBuilder<App\Post>|int<0, max>', Post::when($condition, fn ($q) => $q->count()));
}
