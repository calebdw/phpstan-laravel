<?php

declare(strict_types=1);

namespace App;

use Illuminate\Database\Eloquent\Attributes\RouteKey;
use Illuminate\Database\Eloquent\Model;

/** @property string $slug */
#[RouteKey('slug')]
final class AttributedRouteKeyModel extends Model
{
}
