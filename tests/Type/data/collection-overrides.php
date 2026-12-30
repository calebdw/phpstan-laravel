<?php

namespace CollectionOverrides;

use App\User;
use Illuminate\Database\Eloquent\Collection as EloquentCollection;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;
use Illuminate\Support\LazyCollection;

use function PHPStan\Testing\assertType;

class Own
{
}

/**
 * @template TKey of array-key
 * @template TValue
 * @extends Collection<TKey, TValue>
 */
class Custom extends Collection
{
    public function sum($callback = null): Own
    {
        return new Own();
    }

    public function max($callback = null): Own
    {
        return new Own();
    }

    public function avg($callback = null): Own
    {
        return new Own();
    }

    public function median($key = null): Own
    {
        return new Own();
    }

    public function mode($key = null): Own
    {
        return new Own();
    }

    public function value($key, $default = null): Own
    {
        return new Own();
    }

    public function pluck($value, $key = null): Own
    {
        return new Own();
    }

    public function keyBy($keyBy): Own
    {
        return new Own();
    }

    public function groupBy($groupBy, $preserveKeys = false): Own
    {
        return new Own();
    }

    public function countBy($countBy = null): Own
    {
        return new Own();
    }

    public function duplicates($callback = null, $strict = false): Own
    {
        return new Own();
    }

    public function only($keys): Own
    {
        return new Own();
    }

    public function except($keys): Own
    {
        return new Own();
    }

    public function select($keys): Own
    {
        return new Own();
    }

    public function flatten($depth = INF): Own
    {
        return new Own();
    }

    public function collapse(): Own
    {
        return new Own();
    }

    public function dot($depth = INF): Own
    {
        return new Own();
    }

    public function concat($source): Own
    {
        return new Own();
    }

    public function pad($size, $value): Own
    {
        return new Own();
    }

    public function zip($items): Own
    {
        return new Own();
    }

    public function filter(?callable $callback = null): Own
    {
        return new Own();
    }

    public function reject($callback = true): Own
    {
        return new Own();
    }

    public function whereNotNull($key = null): Own
    {
        return new Own();
    }

    public function mapSpread(callable $callback): Own
    {
        return new Own();
    }

    public function mapToGroups(callable $callback): Own
    {
        return new Own();
    }

    public function pipeThrough($callbacks): Own
    {
        return new Own();
    }

    /** @return array{own: 1} */
    public function toArray(): array
    {
        return ['own' => 1];
    }

    /** @return array{own: 1} */
    public function reduceSpread(callable $callback, ...$initial): array
    {
        return ['own' => 1];
    }
}

trait OwnSum
{
    public function sum($callback = null): Own
    {
        return new Own();
    }
}

/**
 * @template TKey of array-key
 * @template TValue
 * @extends Collection<TKey, TValue>
 */
class UsesTrait extends Collection
{
    use OwnSum;
}

/**
 * @template TKey of array-key
 * @template TModel of \Illuminate\Database\Eloquent\Model
 * @extends EloquentCollection<TKey, TModel>
 */
class CustomEloquent extends EloquentCollection
{
    public function map(callable $callback): Own
    {
        return new Own();
    }

    public function modelKeys(): Own
    {
        return new Own();
    }

    public function getDictionary($items = null): Own
    {
        return new Own();
    }
}

/** @extends LengthAwarePaginator<int, User> */
class CustomPaginator extends LengthAwarePaginator
{
    public function getCollection(): Own
    {
        return new Own();
    }
}

/**
 * An override keeps its declared return type.
 *
 * @param Custom<string, User> $custom
 * @param UsesTrait<string, User> $trait
 * @param CustomEloquent<int, User> $eloquent
 * @param Collection<int, Custom<string, User>> $nested
 */
function test(Custom $custom, UsesTrait $trait, CustomEloquent $eloquent, CustomPaginator $paginator, Collection $nested): void
{
    assertType('CollectionOverrides\Own', $custom->sum('id'));
    assertType('CollectionOverrides\Own', $custom->max('id'));
    assertType('CollectionOverrides\Own', $custom->avg('id'));
    assertType('CollectionOverrides\Own', $custom->median('id'));
    assertType('CollectionOverrides\Own', $custom->mode('id'));
    assertType('CollectionOverrides\Own', $custom->value('id'));
    assertType('CollectionOverrides\Own', $custom->pluck('id'));
    assertType('CollectionOverrides\Own', $custom->keyBy('id'));
    assertType('CollectionOverrides\Own', $custom->groupBy('id'));
    assertType('CollectionOverrides\Own', $custom->countBy('id'));
    assertType('CollectionOverrides\Own', $custom->duplicates('id'));
    assertType('CollectionOverrides\Own', $custom->only(['a']));
    assertType('CollectionOverrides\Own', $custom->except(['a']));
    assertType('CollectionOverrides\Own', $custom->select(['id']));
    assertType('CollectionOverrides\Own', $custom->flatten());
    assertType('CollectionOverrides\Own', $custom->concat([1]));
    assertType('CollectionOverrides\Own', $custom->pad(1, 1));
    assertType('CollectionOverrides\Own', $custom->zip([1]));
    assertType('CollectionOverrides\Own', $custom->filter());
    assertType('CollectionOverrides\Own', $custom->reject(fn ($u) => $u->id > 1));
    assertType('CollectionOverrides\Own', $custom->whereNotNull());
    assertType('CollectionOverrides\Own', $custom->mapToGroups(fn ($u) => [$u->id => $u]));
    assertType('CollectionOverrides\Own', $custom->pipeThrough([fn ($c) => 1]));
    assertType('array{own: 1}', $custom->toArray());
    assertType('array{own: 1}', $custom->reduceSpread(fn ($carry, $u) => [$carry], 0));
    assertType('array<int, array{own: 1}>', $nested->toArray());

    assertType('CollectionOverrides\Own', $trait->sum('id'));
    assertType('int<0, max>|null', $trait->max('id'));

    assertType('CollectionOverrides\Own', $eloquent->map(fn ($u) => $u->id > 1 ? $u : null));
    assertType('CollectionOverrides\Own', $eloquent->modelKeys());
    assertType('CollectionOverrides\Own', $eloquent->getDictionary());
    assertType('CollectionOverrides\Own', $paginator->getCollection());
}

/** @param Custom<int, array{string, int}> $rows */
function rows(Custom $rows): void
{
    assertType('CollectionOverrides\Own', $rows->collapse());
    assertType('CollectionOverrides\Own', $rows->dot());
    assertType('CollectionOverrides\Own', $rows->mapSpread(fn ($a, $b) => $b));

    // The override decides what it passes to the callback.
    $rows->mapSpread(function ($a, $b): void {
        assertType('mixed', $a);
        assertType('mixed', $b);
    });
    $rows->reduceSpread(function ($carry, $row): array {
        assertType('mixed', $row);

        return [$carry];
    }, 0);
}

/**
 * An override on one member says nothing about the others.
 *
 * @param Custom<string, User>|LazyCollection<string, User> $either
 */
function union(Custom|LazyCollection $either): void
{
    assertType('CollectionOverrides\Own|int', $either->sum('id'));
    assertType('CollectionOverrides\Own|Illuminate\Support\LazyCollection<int, int<0, max>>', $either->pluck('id'));
    assertType('CollectionOverrides\Own|Illuminate\Support\LazyCollection<int<0, max>, App\User>', $either->keyBy('id'));
}
