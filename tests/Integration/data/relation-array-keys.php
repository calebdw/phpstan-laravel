<?php

namespace RelationArrayKeysIntegration;

use App\User;
use Closure;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/** @param array<TKey of array-key, (Closure(relation-of<User, TKey>): mixed)|string> $relations */
function eagerUsers(array $relations): void
{
}

eagerUsers(['accounts' => function (HasMany $q): void {}, 'group' => function (BelongsTo $q): void {}]);
eagerUsers(['accounts' => function (BelongsTo $q): void {}, 'group' => function (HasMany $q): void {}]);
