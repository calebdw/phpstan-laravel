<?php

namespace App;

use Illuminate\Database\Eloquent\Model;

/**
 * @property string $slug
 */
final class SlugModel extends Model
{
    public function getRouteKeyName(): string
    {
        return 'slug';
    }
}
