<?php

declare(strict_types=1);

namespace CollectionListAll;

use App\Transaction;
use App\TransactionCollection;
use App\User;
use Illuminate\Database\Eloquent\Collection as EloquentCollection;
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

class Holder
{
    /** @param Collection<string, User> $users */
    public function __construct(public Collection $users)
    {
    }
}

/**
 * @param Collection<string, int>|null $collection
 * @param LazyCollection<int, User>|null $lazy
 * @param EloquentCollection<int, User>|null $models
 * @param Collection<string, int>|LazyCollection<int, User>|null $union
 */
function nullsafe(
    ?Holder $holder,
    ?Collection $collection,
    ?LazyCollection $lazy,
    ?EloquentCollection $models,
    Collection|LazyCollection|null $union,
    ?CustomKeys $keys,
    ?CustomKeysResult $all,
): void {
    assertType('list<App\User>|null', $holder?->users->values()->all());
    assertType('list<string>|null', $holder?->users->keys()->all());
    assertType('list<string>|null', $holder?->users->map(fn ($u) => $u->email)->values()->all());
    assertType('list<App\User>', $holder?->users->values()->all() ?? []);

    assertType('list<int>|null', $collection?->values()->all());
    assertType('list<string>|null', $collection?->keys()->all());
    assertType('list<int>|null', $collection?->values()?->all());
    assertType('list<App\User>|null', $lazy?->values()->all());
    assertType('list<int>|null', $models?->keys()->all());
    assertType('list<App\User|int>|null', $union?->values()->all());

    assertType('array<string, string>|null', $keys?->keys()->all());
    assertType('array<string, string>|null', $all?->keys()->all());
}
