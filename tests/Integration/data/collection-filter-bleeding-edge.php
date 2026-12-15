<?php

namespace CollectionFilterBleedingEdge;

use Illuminate\Support\Collection;

enum Suit: string
{
    case Hearts = 'h';
    case Spades = 's';
}

class Item
{
    public bool $active = true;
}

final class SpecialItem extends Item {}

/**
 * @template TItem of Item
 * @extends Collection<array-key, TItem>
 */
class ItemCollection extends Collection {}

/**
 * @param list<string> $names
 * @return Collection<int, string>
 */
function listKeys(array $names): Collection
{
    return collect($names)->filter(fn ($n) => $n !== 'foo');
}

/**
 * @param list<string> $names
 * @return Collection<int, non-falsy-string>
 */
function listKeysWithoutCallback(array $names): Collection
{
    return collect($names)->filter();
}

/** @return Collection<string, int> */
function shapeKeys(int $id, int|null $parentId): Collection
{
    return collect(['id' => $id, 'parent_id' => $parentId])->reject(fn ($v) => $v === null);
}

/**
 * @param Collection<int, Suit> $suits
 * @return Collection<int, string>
 */
function enumValues(Collection $suits): Collection
{
    return $suits->map(fn ($s) => $s->value)->where(fn ($v, $k) => $k > 0);
}

/** @return ItemCollection<Item> */
function subclassTemplate(SpecialItem $item): ItemCollection
{
    return (new ItemCollection([$item]))->filter(fn ($i) => $i->active);
}
