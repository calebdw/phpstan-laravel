<?php

declare(strict_types=1);

namespace App;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class DynamicRelationModel extends Model
{
    public static function registerScopedRelation(): void
    {
        User::resolveRelationUsing('registeredScoped', static fn ($u) => self::scopedRelation($u));
    }

    /** @return HasMany<Account, User> */
    private static function scopedRelation(User $user): HasMany
    {
        return $user->hasMany(Account::class);
    }

    /** @return HasMany<Post, $this> */
    public function registeredNative(): HasMany
    {
        return $this->hasMany(Post::class);
    }
}
