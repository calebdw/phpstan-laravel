<?php

namespace CollectionNullsafeChain;

use App\User;
use Illuminate\Database\Eloquent\Collection as EloquentCollection;
use Illuminate\Support\Collection;
use Illuminate\Support\LazyCollection;

use function PHPStan\Testing\assertType;

class Holder
{
    /** @param Collection<int, User|null> $users */
    public function __construct(public Collection $users)
    {
    }
}

/** @param LazyCollection<int, User|null>|null $lazy */
function test(?Holder $holder, ?LazyCollection $lazy): void
{
    assertType('Illuminate\Support\Collection<int, App\User>|null', $holder?->users->filter(fn ($u) => $u instanceof User));
    assertType('Illuminate\Support\Collection<int, App\User>|null', $holder?->users->filter());
    assertType('Illuminate\Support\Collection<int, App\User>|null', $holder?->users->reject(fn ($u) => $u === null));
    assertType('Illuminate\Support\Collection<int, App\User>|null', $holder?->users->whereNotNull());
    assertType('Illuminate\Support\Collection<int, null>|null', $holder?->users->whereNull());
    assertType('Illuminate\Support\Collection<int, App\User>|null', $holder?->users->values()->filter(fn ($u) => $u instanceof User));
    assertType('Illuminate\Support\LazyCollection<int, App\User>|null', $lazy?->filter());
    assertType('Illuminate\Support\LazyCollection<int, App\User>|null', $lazy?->whereNotNull());
}

abstract class Collections
{
    /** @var Collection<string, User> */
    public Collection $users;

    /** @var EloquentCollection<int, User> */
    public EloquentCollection $models;

    /** @var LazyCollection<int, User> */
    public LazyCollection $lazy;

    /** @var Collection<int, array{a: int, b?: string}> */
    public Collection $shapes;

    /** @var Collection<int, array<string, int>> */
    public Collection $nested;

    /** @var Collection<int, array{string, int}> */
    public Collection $pairs;
}

function keysAndColumns(?Collections $x): void
{
    assertType('Illuminate\Support\Collection<int, string>|null', $x?->users->pluck('email'));
    assertType('Illuminate\Support\Collection<int<0, max>, string>|null', $x?->users->pluck('email', 'id'));
    assertType('Illuminate\Support\LazyCollection<int<0, max>, string>|null', $x?->lazy->pluck('email', 'id'));
    assertType('Illuminate\Support\Collection<string, App\User>|null', $x?->users->keyBy('email'));
    assertType('Illuminate\Database\Eloquent\Collection<string, App\User>|null', $x?->models->keyBy('email'));
    assertType('Illuminate\Support\Collection<string, Illuminate\Support\Collection<int, App\User>>|null', $x?->users->groupBy('email'));
    assertType('Illuminate\Support\Collection<string, int>|null', $x?->users->countBy('email'));
    assertType('Illuminate\Support\Collection<string, string>|null', $x?->users->duplicates('email'));
    assertType("Illuminate\Support\Collection<'a', Illuminate\Support\Collection<int, App\User>>|null", $x?->users->mapToGroups(fn ($u) => ['a' => $u]));
    assertType('string|null', $x?->users->value('email'));
}

function aggregates(?Collections $x): void
{
    assertType('int|null', $x?->users->sum('id'));
    assertType('int', $x?->users->sum('id') ?? 0);
    assertType('int<0, max>|null', $x?->users->min('id'));
    assertType('int<0, max>|null', $x?->users->max('id'));
    assertType('float|int<0, max>|null', $x?->users->median('id'));
    assertType('list<int<0, max>>|null', $x?->users->mode('id'));
}

function shapes(?Collections $x): void
{
    assertType("Illuminate\Support\Collection<'a', App\User>|null", $x?->users->only(['a']));
    assertType('Illuminate\Support\Collection<int<min, -1>|int<1, max>, array{a: int, b?: string}>|null', $x?->shapes->except([0]));
    assertType('Illuminate\Support\Collection<int, array{a: int}>|null', $x?->shapes->select(['a']));
    assertType('Illuminate\Support\Collection<string, int|string>|null', $x?->shapes->dot());
    assertType('Illuminate\Support\Collection<int, int>|null', $x?->nested->collapse());
    assertType('Illuminate\Support\Collection<string, int>|null', $x?->nested->collapseWithKeys());
    assertType('Illuminate\Support\Collection<int, int>|null', $x?->nested->flatten());
    assertType('array<int, array<string, int>>|null', $x?->nested->toArray());
    assertType('array<int, App\User>|null', $x?->models->getDictionary());
    assertType('array<int, int|null>|null', $x?->models->modelKeys());
    assertType('Illuminate\Support\Collection<string, array{id: int<0, max>}>|null', $x?->users->map->only('id'));
}

function callbacks(?Collections $x): void
{
    assertType('Illuminate\Support\Collection<int, int>|null', $x?->pairs->mapSpread(fn ($a, $b) => $b));
    assertType('array{Illuminate\Support\Collection<string, App\User>}|null', $x?->users->pipeThrough([fn ($c) => [$c]]));

    $x?->pairs->eachSpread(function ($a, $b): void {
        assertType('string', $a);
        assertType('int', $b);
    });
    $x?->users->reduceSpread(function ($carry, $user, $key) {
        assertType('App\User', $user);
        assertType('string', $key);

        return [$carry];
    }, 0);
}
