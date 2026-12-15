<?php

declare(strict_types=1);

namespace App;

use Illuminate\Database\Eloquent\Model;
use Laravel\Scout\Searchable;

class SearchablePost extends Model
{
    use Searchable;
}
