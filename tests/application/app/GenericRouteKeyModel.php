<?php

declare(strict_types=1);

namespace App;

use Illuminate\Database\Eloquent\Model;

/**
 * @template TValue of int|string
 * @property TValue $slug
 */
final class GenericRouteKeyModel extends Model
{
    public function getRouteKeyName(): string
    {
        return 'slug';
    }
}
