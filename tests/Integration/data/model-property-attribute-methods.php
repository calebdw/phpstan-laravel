<?php

namespace ModelPropertyAttributeMethods;

use App\User;

/** @param non-empty-list<non-empty-string> $keys */
function attributes(User $user, string $key, array $keys): void
{
    $user->updateOrFail(['foo' => 'value']);
    $user->updateQuietly(['foo' => 'value']);
    $user->isDirty('foo');
    $user->isClean(['name', 'foo']);
    $user->wasChanged('foo');
    $user->getAttribute('foo');
    $user->setAttribute('foo', 'value');

    $user->updateOrFail(['email' => 'user@example.com'], ['touch' => false]);
    $user->updateQuietly(['name' => 'Name']);
    $user->updateOrFail();
    $user->updateQuietly();
    $user->isDirty();
    $user->isClean(null);
    $user->wasChanged(['name', 'email']);
    $user->isDirty($key);
    $user->isClean($keys);
    $user->getAttribute($key);
    $user->setAttribute($key, null);
    $user->getAttribute('accounts');
    $user->getAttribute('only_available_with_accessor');
    $user->getAttribute('propertyDefinedOnlyInAnnotation');
    $user->isDirty('email', 'name');
}
