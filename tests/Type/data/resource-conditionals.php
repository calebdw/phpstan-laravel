<?php

declare(strict_types=1);

namespace ResourceConditionals;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Http\Resources\Json\JsonResource;
use function PHPStan\Testing\assertType;

/**
 * @property string|null $nickname
 * @property int $score
 * @property float|null $line_items_avg_price
 * @property numeric-string|null $line_items_sum_price
 * @property int|null $line_items_max_quantity
 * @property float|null $line_items_max_price
 * @property numeric-string|null $archived_items_count
 * @property float|null $archived_items_avg_price
 * @property string|null $manual_count
 * @property int|null $manual_exists
 */
class Invoice extends Model
{
    /** @return HasMany<LineItem, $this> */
    public function lineItems(): HasMany
    {
        return $this->hasMany(LineItem::class);
    }

    /** @return HasMany<LineItem, $this> */
    public function archivedItems(): HasMany
    {
        return $this->hasMany(LineItem::class);
    }
}

class LineItem extends Model {}

/**
 * @property int|null $nickname
 * @property string|null $line_items_avg_price
 */
class OtherInvoice extends Model
{
    /** @return HasMany<LineItem, $this> */
    public function lineItems(): HasMany
    {
        return $this->hasMany(LineItem::class);
    }
}

/** @mixin Invoice */
class InvoiceResource extends JsonResource
{
    /**
     * @param 'nickname'|'score' $attributes
     * @param 'nickname'|'missing' $uncertain
     * @param 'lineItems'|'missing' $relationships
     * @param 'lineItems'|'archivedItems' $knownRelationships
     * @param 'price'|'quantity' $columns
     * @param 'avg'|'sum' $aggregates
     */
    public function test(string $attributes, string $uncertain, string $relationships, string $knownRelationships, string $columns, string $aggregates, string $unknown): void
    {
        $this->whenHas('nickname', fn ($v) => assertType('string|null', $v));
        $this->whenHas(attribute: 'score', value: fn ($v) => assertType('int', $v));
        $this->whenHas($attributes, fn ($v) => assertType('int|string|null', $v));
        $this->whenHas($uncertain, fn ($v) => assertType('mixed', $v));
        $this->whenHas($unknown, fn ($v) => assertType('mixed', $v));
        $this->whenHas('missing', fn ($v) => assertType('mixed', $v));
        $this->whenHas('nickname', fn ($v) => $v, fn ($v) => assertType('mixed', $v));

        $this->whenCounted('lineItems', fn ($v) => assertType('int<0, max>', $v));
        $this->whenCounted(relationship: 'line_items', value: fn ($v) => assertType('int<0, max>', $v));
        $this->whenCounted('line_items_count', fn ($v) => assertType('int<0, max>', $v));
        $this->whenCounted('manual', fn ($v) => assertType('string', $v));
        $this->whenCounted($knownRelationships, fn ($v) => assertType('int<0, max>|numeric-string', $v));
        $this->whenCounted($relationships, fn ($v) => assertType('mixed', $v));
        $this->whenCounted($unknown, fn ($v) => assertType('mixed', $v));
        $this->whenCounted('missing', fn ($v) => assertType('mixed', $v));
        $this->whenCounted('lineItems', fn ($v) => $v, fn ($v) => assertType('mixed', $v));

        $this->whenExistsLoaded('lineItems', fn ($v) => assertType('bool', $v));
        $this->whenExistsLoaded('line_items', fn ($v) => assertType('bool', $v));
        $this->whenExistsLoaded('line_items_exists', fn ($v) => assertType('bool', $v));
        $this->whenExistsLoaded(relationship: 'lineItems', value: fn ($v) => assertType('bool', $v));
        $this->whenExistsLoaded('manual', fn ($v) => assertType('int', $v));
        $this->whenExistsLoaded($knownRelationships, fn ($v) => assertType('bool', $v));
        $this->whenExistsLoaded('missing', fn ($v) => assertType('mixed', $v));
        $this->whenExistsLoaded($relationships, fn ($v) => assertType('mixed', $v));
        $this->whenExistsLoaded($unknown, fn ($v) => assertType('mixed', $v));
        $this->whenExistsLoaded('lineItems', fn ($v) => $v, fn ($v) => assertType('mixed', $v));

        $this->whenAggregated('lineItems', 'price', 'avg', fn ($v) => assertType('float', $v));
        $this->whenAggregated(value: fn ($v) => assertType('numeric-string', $v), aggregate: 'sum', column: 'price', relationship: 'lineItems');
        $this->whenAggregated('lineItems', 'quantity', 'max', fn ($v) => assertType('int', $v));
        $this->whenAggregated('lineItems', 'price', $aggregates, fn ($v) => assertType('float|numeric-string', $v));
        $this->whenAggregated('lineItems', $columns, 'max', fn ($v) => assertType('float|int', $v));
        $this->whenAggregated($knownRelationships, 'price', 'avg', fn ($v) => assertType('float', $v));
        $this->whenAggregated('lineItems', $columns, 'avg', fn ($v) => assertType('mixed', $v));
        $this->whenAggregated($relationships, 'price', 'avg', fn ($v) => assertType('mixed', $v));
        $this->whenAggregated('lineItems', 'price', $unknown, fn ($v) => assertType('mixed', $v));
        $this->whenAggregated('lineItems', 'price', 'min', fn ($v) => assertType('mixed', $v));
        $this->whenAggregated('lineItems', 'price', 'avg', fn ($v) => $v, fn ($v) => assertType('mixed', $v));
    }

    public function customReceiver(InvoiceResource|CustomResource $resource): void
    {
        $resource->whenCounted('lineItems', fn ($v) => assertType('mixed', $v));
    }
}

/** @property Invoice|OtherInvoice $resource */
class UnionResource extends JsonResource
{
    public function test(): void
    {
        $this->whenHas('nickname', fn ($v) => assertType('int|string|null', $v));
        $this->whenCounted('lineItems', fn ($v) => assertType('int<0, max>', $v));
        $this->whenExistsLoaded('lineItems', fn ($v) => assertType('bool', $v));
        $this->whenAggregated('lineItems', 'price', 'avg', fn ($v) => assertType('float|string', $v));
    }
}

class UnknownResource extends JsonResource
{
    public function test(): void
    {
        $this->whenHas('nickname', fn ($v) => assertType('mixed', $v));
        $this->whenCounted('lineItems', fn ($v) => assertType('mixed', $v));
        $this->whenExistsLoaded('lineItems', fn ($v) => assertType('mixed', $v));
        $this->whenAggregated('lineItems', 'price', 'avg', fn ($v) => assertType('mixed', $v));
    }
}

/** @mixin Invoice */
class CustomResource extends JsonResource
{
    public function whenCounted($relationship, $value = null, $default = new \Illuminate\Http\Resources\MissingValue)
    {
        return $value;
    }

    public function test(): void
    {
        $this->whenCounted('lineItems', fn ($v) => assertType('mixed', $v));
        $this->whenHas('nickname', fn ($v) => assertType('string|null', $v));
        $this->whenExistsLoaded('lineItems', fn ($v) => assertType('bool', $v));
        $this->whenAggregated('lineItems', 'price', 'avg', fn ($v) => assertType('float', $v));
    }
}
