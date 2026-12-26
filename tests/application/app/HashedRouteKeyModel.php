<?php

namespace App;

use Illuminate\Database\Eloquent\Model;

final class HashedRouteKeyModel extends Model
{
    public function getRouteKey(): string
    {
        return 'hashed';
    }
}
