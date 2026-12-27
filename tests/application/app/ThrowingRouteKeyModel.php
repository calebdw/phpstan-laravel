<?php

declare(strict_types=1);

namespace App;

use Illuminate\Database\Eloquent\Model;
use LogicException;

final class ThrowingRouteKeyModel extends Model
{
    public function getRouteKeyName(): string
    {
        throw new LogicException('The route key is unavailable during analysis.');
    }
}
