<?php

declare(strict_types=1);

namespace ResourceInferenceIntegration;

use Illuminate\Database\Eloquent\Attributes\UseResource;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Http\Resources\Json\JsonResource;

/** @property string|null $nickname
 *  @property float|null $items_avg_price
 */
class Invoice extends Model
{
    /** @return HasMany<Item, $this> */
    public function items(): HasMany
    {
        return $this->hasMany(Item::class);
    }
}

#[UseResource(ItemResource::class)]
class Item extends Model {}

class ItemResource extends JsonResource {}

/** @mixin Invoice */
class InvoiceResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(mixed $request): array
    {
        return [
            'items' => $this->whenLoaded('items', fn ($v) => $v->map(fn ($m) => $m->toResource())),
            'nickname' => $this->whenHas('nickname', fn ($v) => $v === null ? null : strtoupper($v)),
            'count' => $this->whenCounted('items', fn ($v) => $v + 1),
            'exists' => $this->whenExistsLoaded('items', fn ($v) => $v ? 'yes' : 'no'),
            'average' => $this->whenAggregated('items', 'price', 'avg', fn ($v) => round($v, 2)),
        ];
    }

    public function invalidCountCallback(): mixed
    {
        return $this->whenCounted('items', fn ($v) => strlen($v));
    }
}
