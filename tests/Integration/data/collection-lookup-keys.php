<?php

namespace CollectionLookupKeys;

use App\User;
use Illuminate\Database\Eloquent\Collection as EloquentCollection;
use Illuminate\Support\Collection;
use Illuminate\Support\Enumerable;
use Illuminate\Support\LazyCollection;

/**
 * @param Collection<int<0, max>, string> $names
 * @param Collection<'x'|'y', string> $literals
 * @param Collection<int<0, max>|'x', string> $mixed
 * @param Collection<array-key, string> $unknown
 * @param Enumerable<int<0, max>, string> $enumerable
 * @param LazyCollection<int<0, max>, string> $lazy
 * @param EloquentCollection<int<0, max>, User> $users
 */
function accepted(Collection $names, Collection $literals, Collection $mixed, Collection $unknown, Enumerable $enumerable, LazyCollection $lazy, EloquentCollection $users, int $id, string $key): void
{
    User::query()->pluck('name', 'id')->get($id);
    User::all()->keyBy('id')->get($id);

    $names->get($id);
    $names->get(null);
    $names->has($id);
    $names->has([$id]);
    $names->hasAny([$id]);
    $names->only([$id]);
    $names->except([$id]);
    $names->only(new Collection([$id]));
    $literals->get($key);
    $literals->get('x');
    $mixed->get($id);
    $mixed->get($key);
    $unknown->get($id);
    $unknown->get($key);
    $enumerable->get($id);
    $enumerable->has($id);
    $enumerable->only([$id]);
    $enumerable->except([$id]);
    $lazy->get($id);
    $lazy->only([$id]);
    $lazy->except([$id]);
    $users->get($id);
}

/**
 * @template TKey of array-key
 * @template TValue
 *
 * @param Collection<TKey, TValue> $items
 * @param TKey $key
 *
 * @return TValue|null
 */
function generic(Collection $items, int|string $key): mixed
{
    return $items->has($key) ? $items->get($key) : null;
}

/**
 * @template TKey of array-key
 * @template TValue
 *
 * @extends Collection<TKey, TValue>
 */
class OverridingCollection extends Collection
{
    /**
     * @template TGetDefault
     *
     * @param TKey|null $key
     * @param TGetDefault|(\Closure(): TGetDefault) $default
     *
     * @return TValue|TGetDefault
     */
    public function get($key, $default = null)
    {
        return parent::get($key, $default);
    }
}

/**
 * @param Collection<int<0, max>, string> $names
 * @param Collection<'x'|'y', string> $literals
 * @param LazyCollection<int<0, max>, string> $lazy
 */
function impossible(Collection $names, Collection $literals, LazyCollection $lazy, int $id): void
{
    $names->get('a');
    $names->has(['a']);
    $names->hasAny('a');
    $names->only(['a']);
    $names->except(['a']);
    $names->get(-1);
    $literals->get(5);
    $literals->get('z');
    $literals->has(['x', 'z']);
    $lazy->get('a');

    // These change the collection, so they still need an exact key.
    $names->put($id, 'a');
    $names->pull($id);
}

/**
 * @template TKey of array-key
 *
 * @param Collection<TKey, string> $names
 * @param lookup-key<TKey> $key
 */
function nameOf(Collection $names, int|string $key): string
{
    return $names->get($key, 'unknown');
}

/** @param Collection<int<0, max>, string> $names */
function callsNameOf(Collection $names, int $id): void
{
    nameOf($names, $id);
    nameOf($names, 'a');
}
