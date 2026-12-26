<?php

declare(strict_types=1);

namespace ModelAggregates;

use App\Account;
use App\GenericRouteKeyModel;
use App\Post;
use App\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Query\Builder as QueryBuilder;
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
    assertType('int<0, max>|null', $users->max('users.id'));
    assertType('int<0, max>|null', $users->min(column: 'id'));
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

/**
 * @param Builder<User> $users
 * @param Builder<GenericRouteKeyModel<int|string>> $unknownSchema
 * @param Builder<User|GenericRouteKeyModel<int|string>> $partlyKnownSchema
 * @param HasMany<Account, User> $accounts
 * @param Builder<User>|HasMany<Account, User> $receivers
 * @param 'min'|'max' $function
 * @param list<string> $columns
 */
function aggregates(
    Builder $users,
    Builder $unknownSchema,
    Builder $partlyKnownSchema,
    HasMany $accounts,
    Builder|HasMany $receivers,
    string $function,
    array $columns,
): void {
    assertType('int<0, max>|null', $users->aggregate('min', ['id']));
    assertType('string|null', $users->aggregate('MAX', ['name']));
    assertType('int<0, max>|null', $users->aggregate($function, ['id']));
    assertType('int<0, max>|numeric-string|null', $users->aggregate('count'));
    assertType('int<0, max>|numeric-string|null', $accounts->aggregate('count', ['*']));
    assertType('float|int|numeric-string|null', $users->aggregate('sum', ['id']));
    assertType('float|int|numeric-string|null', $users->aggregate('avg', ['decimal']));
    assertType('string|null', $accounts->aggregate(function: 'max', columns: ['accounts.name']));
    assertType('int<0, max>|null', $receivers->min('id'));
    assertType('int<0, max>|null', $receivers->aggregate('max', ['id']));

    assertType('float|int|numeric-string', $users->sum('id'));
    assertType('float|int|numeric-string|null', $users->avg('id'));
    assertType('float|int|numeric-string|null', $accounts->average('id'));
    assertType('int<0, max>', $users->count());
    assertType('float|int', $users->numericAggregate('min', ['id']));

    assertType('mixed', $unknownSchema->max('id'));
    assertType('mixed', $partlyKnownSchema->max('id'));
    assertType('mixed', $users->max('other.id'));
    assertType('mixed', $users->aggregate('unknown', ['id']));
    assertType('mixed', $users->aggregate('min', [DB::raw('id')]));
    assertType('mixed', $users->aggregate('min', $columns));
    assertType('mixed', $users->aggregate('min', ['id', 'name']));
    assertType('mixed', $users->aggregate('avg', ['name']));
}

/** @extends HasMany<User, User> */
class CustomRelation extends HasMany
{
    public function max($column): false
    {
        return false;
    }
}

class CustomQueryBuilder extends QueryBuilder
{
    public function max($column): mixed
    {
        return $column;
    }
}

/**
 * @template TModel of Model
 * @extends Builder<TModel>
 */
class CustomBuilder extends Builder
{
    public function toBase(): CustomQueryBuilder
    {
        return new CustomQueryBuilder($this->getConnection());
    }
}

/**
 * @param CustomBuilder<User> $builder
 * @param Builder<User>|CustomRelation $receivers
 */
function customQueries(CustomBuilder $builder, CustomRelation $relation, Builder|CustomRelation $receivers): void
{
    assertType('mixed', $builder->max('id'));
    assertType('int<0, max>|null', $builder->min('id'));
    assertType('false', $relation->max('id'));
    assertType('int<0, max>|false|null', $receivers->max('id'));
}

/** @extends Builder<User> */
class DeclaresAggregate extends Builder
{
    public function aggregate($function, $columns = ['*']): bool
    {
        return true;
    }
}

class ScopedModel extends User
{
    /** @param Builder<static> $query */
    protected function scopeMax(Builder $query, string $column): void
    {
    }
}

function customAggregates(DeclaresAggregate $builder): void
{
    assertType('bool', $builder->aggregate('max', ['id']));
    assertType('Illuminate\Database\Eloquent\Builder<ModelAggregates\ScopedModel>', ScopedModel::query()->max('id'));
}
