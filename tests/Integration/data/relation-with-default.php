<?php

namespace RelationWithDefaultIntegration;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Related extends Model
{
}

class Owner extends Model
{
    /** @return BelongsTo<Related, $this, Related> */
    public function missingDefault(): BelongsTo
    {
        return $this->belongsTo(Related::class);
    }

    /** @return BelongsTo<Related, $this, Related> */
    public function disabledDefault(): BelongsTo
    {
        return $this->belongsTo(Related::class)->withDefault(false);
    }
}
