<?php

declare(strict_types=1);

namespace CollectionFixedValueType;

use App\User;
use App\UserCollection;
use Illuminate\Support\Collection;

use function PHPStan\Testing\assertType;

class Line
{
    public string $sku = '';
}

/** @extends Collection<int, Line> */
class Lines extends Collection
{
    public function test(): void
    {
        assertType('Illuminate\Support\Collection<int, string>', $this->pluck('sku'));
        assertType('static(CollectionFixedValueType\Lines)', $this->filter(fn ($l) => $l->sku !== ''));
    }
}

/**
 * @template TKey of array-key
 * @template TValue
 * @template TMeta
 * @extends Collection<TKey, TValue>
 */
class Tagged extends Collection
{
}

/** @extends Tagged<int, Line, 'meta'> */
class TaggedLines extends Tagged
{
}

/** A class that fixes its value type cannot describe a collection of other values. */
function test(Lines $lines, UserCollection $users, TaggedLines $tagged): void
{
    assertType('Illuminate\Support\Collection<int, string>', $lines->pluck('sku'));
    assertType('Illuminate\Support\Collection<int, mixed>', $lines->pluck('unknown'));
    assertType('Illuminate\Support\Collection<int, string>', $lines->duplicates('sku'));
    assertType('Illuminate\Support\Collection<int, CollectionFixedValueType\Line|int>', $lines->concat([1]));
    assertType('Illuminate\Support\Collection<string, CollectionFixedValueType\Lines>', $lines->groupBy('sku'));
    assertType('Illuminate\Database\Eloquent\Collection<int, string>', $users->duplicates('email'));

    assertType("CollectionFixedValueType\\Tagged<int, string, 'meta'>", $tagged->pluck('sku'));

    assertType('CollectionFixedValueType\Lines', $lines->keyBy('sku'));
    assertType('CollectionFixedValueType\Lines', $lines->only([1]));
    assertType('CollectionFixedValueType\Lines', $lines->concat([new Line()]));
    assertType('App\UserCollection', $users->keyBy('email'));
}
