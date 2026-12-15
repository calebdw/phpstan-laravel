<?php

namespace CollectionSubclassTemplates;

use Illuminate\Database\Eloquent\Attributes\CollectedBy;
use Illuminate\Database\Eloquent\Collection as EloquentCollection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Collection;

use function PHPStan\Testing\assertType;

class Item
{
    public bool $active = true;
}

final class SpecialItem extends Item {}

/**
 * @template TItem of Item
 * @extends Collection<array-key, TItem>
 */
class ItemCollection extends Collection
{
    /** @return static */
    public function active(): static
    {
        assertType('static(CollectionSubclassTemplates\ItemCollection<TItem of CollectionSubclassTemplates\Item (class CollectionSubclassTemplates\ItemCollection, argument)>)', $this->filter(fn ($i) => $i->active));
        assertType('static(CollectionSubclassTemplates\ItemCollection<TItem of CollectionSubclassTemplates\Item (class CollectionSubclassTemplates\ItemCollection, argument)>)', $this->reject(fn ($i) => ! $i->active));
        assertType('static(CollectionSubclassTemplates\ItemCollection<TItem of CollectionSubclassTemplates\Item (class CollectionSubclassTemplates\ItemCollection, argument)>)', $this->filter());

        return $this->filter(fn ($i) => $i->active);
    }
}

/**
 * @template TSlot of array-key
 * @extends Collection<TSlot, Item>
 */
class KeyCollection extends Collection {}

/**
 * @template TItem of Item
 * @template TSlot of array-key
 * @extends Collection<TSlot, TItem>
 */
class ReversedCollection extends Collection {}

/**
 * @template TNode of Item
 * @extends ItemCollection<TNode>
 */
class InheritedCollection extends ItemCollection {}

/**
 * @template TItem of Item
 * @template TContext
 * @extends Collection<array-key, TItem>
 */
class ContextCollection extends Collection {}

/**
 * @template TItem of Model
 * @extends EloquentCollection<int, TItem>
 */
class ModelItems extends EloquentCollection {}

#[CollectedBy(ModelItems::class)]
class CollectionModel extends Model {}

/**
 * @param ItemCollection<SpecialItem> $items
 * @param KeyCollection<'foo'|'bar'> $keys
 * @param ReversedCollection<Item, 'foo'> $reversed
 * @param InheritedCollection<SpecialItem> $inherited
 * @param ContextCollection<Item, 'context'> $context
 */
function subclasses(ItemCollection $items, KeyCollection $keys, ReversedCollection $reversed, InheritedCollection $inherited, ContextCollection $context): void
{
    assertType('CollectionSubclassTemplates\ItemCollection<CollectionSubclassTemplates\SpecialItem>', $items->filter(fn ($i) => $i->active));
    assertType('CollectionSubclassTemplates\ItemCollection<CollectionSubclassTemplates\SpecialItem>', $items->reject(fn ($i) => ! $i->active));
    assertType('CollectionSubclassTemplates\KeyCollection<\'bar\'|\'foo\'>', $keys->filter(fn ($i) => $i->active));
    assertType('CollectionSubclassTemplates\KeyCollection<\'foo\'>', $keys->only(['foo']));
    assertType('CollectionSubclassTemplates\ReversedCollection<CollectionSubclassTemplates\SpecialItem, \'foo\'>', $reversed->filter(fn ($i) => $i instanceof SpecialItem));
    assertType('CollectionSubclassTemplates\InheritedCollection<CollectionSubclassTemplates\SpecialItem>', $inherited->filter(fn ($i) => $i->active));
    assertType('CollectionSubclassTemplates\ContextCollection<CollectionSubclassTemplates\SpecialItem, \'context\'>', $context->filter(fn ($i) => $i instanceof SpecialItem));
}

/** @param ItemCollection<SpecialItem>|KeyCollection<'foo'> $items */
function unionCollections(ItemCollection|KeyCollection $items): void
{
    assertType('CollectionSubclassTemplates\ItemCollection<CollectionSubclassTemplates\SpecialItem>|CollectionSubclassTemplates\KeyCollection<\'foo\'>', $items->filter(fn ($i) => $i->active));
}

function modelCollection(): void
{
    assertType('CollectionSubclassTemplates\ModelItems<CollectionSubclassTemplates\CollectionModel>', CollectionModel::all());
    assertType('CollectionSubclassTemplates\ModelItems<CollectionSubclassTemplates\CollectionModel>', CollectionModel::query()->get());
    assertType('CollectionSubclassTemplates\ModelItems<CollectionSubclassTemplates\CollectionModel>', CollectionModel::all()->filter(fn ($m) => $m->exists));
}
