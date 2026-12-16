<?php

declare(strict_types=1);

namespace App;

use Closure;
use Illuminate\Http\Resources\Json\JsonResource;

final class ConditionalCallbackResource extends JsonResource
{
    public function conditional(string $method, Closure $value, Closure $default): mixed
    {
        return $method === 'whenAggregated'
            ? $this->whenAggregated('items', 'price', 'avg', $value, $default)
            : $this->{$method}('items', $value, $default);
    }
}
