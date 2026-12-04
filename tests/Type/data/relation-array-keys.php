<?php

namespace RelationArrayKeys;

use App\User;
use Closure;

use function PHPStan\Testing\assertType;

/** @param array<TKey of array-key, (Closure(relation-of<User, TKey>): mixed)|string> $relations */
function eagerUsers(array $relations): void
{
}

/** @param 'accounts'|'group' $name */
function test(string $name): void
{
    eagerUsers([
        'posts',
        'accounts' => fn ($q) => assertType('Illuminate\Database\Eloquent\Relations\HasMany<App\Account, App\User>', $q),
        'group' => fn ($q) => assertType('Illuminate\Database\Eloquent\Relations\BelongsTo<App\Group, App\User, App\Group|null>', $q),
        'posts.comments' => fn ($q) => assertType('Illuminate\Database\Eloquent\Relations\MorphMany<App\Comment, App\Post>', $q),
    ]);

    eagerUsers([
        $name => fn ($q) => assertType('Illuminate\Database\Eloquent\Relations\BelongsTo<App\Group, App\User, App\Group|null>|Illuminate\Database\Eloquent\Relations\HasMany<App\Account, App\User>', $q),
    ]);
}
