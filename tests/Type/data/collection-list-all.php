<?php

declare(strict_types=1);

namespace CollectionListAll;

use App\Transaction;
use App\TransactionCollection;
use App\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection as EloquentCollection;
use Illuminate\Database\Query\Builder as QueryBuilder;
use Illuminate\Support\Collection;
use Illuminate\Support\Enumerable;
use Illuminate\Support\LazyCollection;

use function PHPStan\Testing\assertType;

/**
 * @param Collection<string, int> $strings
 * @param Collection<int, string> $integers
 * @param Collection<int|string, User> $mixed
 * @param LazyCollection<non-empty-string, User> $lazy
 * @param EloquentCollection<int, User> $models
 * @param TransactionCollection<int, Transaction> $custom
 * @param Enumerable<positive-int, User> $enumerable
 * @param Collection<string, int>|LazyCollection<int, User> $union
 */
function lists(
    Collection $strings,
    Collection $integers,
    Collection $mixed,
    LazyCollection $lazy,
    EloquentCollection $models,
    TransactionCollection $custom,
    Enumerable $enumerable,
    Collection|LazyCollection $union,
): void {
    assertType('list<string>', $strings->keys()->all());
    assertType('list<int>', $integers->keys()->all());
    assertType('list<int|string>', $mixed->keys()->all());
    assertType('list<non-empty-string>', $lazy->keys()->all());
    assertType('list<int>', $models->keys()->all());
    assertType('list<int>', $custom->keys()->all());
    assertType('list<int<1, max>>', $enumerable->keys()->all());
    assertType('list<int|string>', $union->keys()->all());
    assertType('list<string>', $strings->KeYs()->all());

    assertType('list<int>', $strings->values()->all());
    assertType('list<App\User>', $lazy->values()->all());
    assertType('list<App\User|int>', $union->values()->all());
    assertType('list<int|string>', $mixed->keys()->values()->all());

    assertType('list<string>', $mixed->pluck('name')->all());
    assertType('list<string>', $lazy->pluck('name')->all());
    assertType('list<string>', $models->pluck('name')->all());
    assertType('list<string>', $models->pluck('name', null)->all());
    assertType('list<string>', $models->pluck(static fn ($u) => $u->email)->all());
    assertType('list<string>', $models->PlUcK(value: 'name')->all());

    assertType('array<string, int>', $strings->all());
    assertType('array<int, App\User>', $models->all());
}

/** @extends Collection<string, int> */
class CustomKeys extends Collection
{
    /** @return Collection<string, string> */
    public function keys(): Collection
    {
        return new Collection(['custom' => 'key']);
    }
}

/** @extends Collection<string, int> */
class CustomValues extends Collection
{
    /** @return Collection<string, int> */
    public function values(): Collection
    {
        return new Collection(['custom' => 1]);
    }
}

/** @extends Collection<int, string> */
class CustomAll extends Collection
{
    /** @return array<string, string> */
    public function all(): array
    {
        return ['custom' => 'value'];
    }
}

/** @extends Collection<string, int> */
class CustomKeysResult extends Collection
{
    /** @return CustomAll */
    public function keys(): Collection
    {
        return new CustomAll(['key']);
    }
}

class OtherSource
{
    /** @return Collection<string, string> */
    public function keys(): Collection
    {
        return new Collection(['custom' => 'key']);
    }
}

/** @param CustomKeys|LazyCollection<int, User> $union */
function overrides(CustomKeys $keys, CustomValues $values, CustomKeysResult $all, OtherSource $other, CustomKeys|LazyCollection $union): void
{
    assertType('array<string, string>', $keys->keys()->all());
    assertType('array<string, int>', $values->values()->all());
    assertType('array<string, string>', $all->keys()->all());
    assertType('array<string, string>', $other->keys()->all());
    assertType('array<int|string, int|string>', $union->keys()->all());
}

/**
 * @param EloquentCollection<int, User> $models
 * @param array{0: string, 1?: string} $args
 */
function keyedPluck(EloquentCollection $models, string|null $key, array $args): void
{
    assertType('array<int<0, max>, string>', $models->pluck('name', 'id')->all());
    assertType('array<int<0, max>, string>', $models->pluck(key: 'id', value: 'name')->all());
    assertType('array<string>', $models->pluck('name', $key)->all());
    assertType('array<mixed>', $models->pluck(...$args)->all());
    assertType('array<int, non-falsy-string>', $models->pluck('name')->filter()->all());
}

/** @param Builder<User> $builder */
function queries(User $user, Builder $builder, QueryBuilder $query): void
{
    assertType('list<string>', User::pluck('name')->all());
    assertType('list<string>', User::query()->pluck('name')->all());
    assertType('list<string>', $builder->where('id', 1)->pluck('name')->all());
    assertType('list<int<0, max>>', $user->accounts()->pluck('id')->all());
    assertType('list<mixed>', $query->pluck('name')->all());
    assertType('array<int, string>', $builder->pluck('name', 'id')->all());
    assertType('array<mixed>', $query->pluck('name', 'id')->all());
}

/** @extends Collection<string, User> */
class CustomPluck extends Collection
{
    /** @return Collection<string, User> */
    public function pluck($value, $key = null): Collection
    {
        return new Collection(['custom' => new User()]);
    }
}

/** @extends Builder<User> */
class CustomPluckBuilder extends Builder
{
    /** @return Collection<string, string> */
    public function pluck($column, $key = null): Collection
    {
        return new Collection(['custom' => 'name']);
    }
}

function pluckOverrides(CustomPluck $collection, CustomPluckBuilder $builder): void
{
    assertType('array<string, App\User>', $collection->pluck('name')->all());
    assertType('array<string, string>', $builder->pluck('name')->all());
}
