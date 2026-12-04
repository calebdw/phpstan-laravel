<?php

namespace DynamicRelations;

use App\ChildUser;
use App\DynamicRelationModel;
use App\GenericRelationModel;
use App\User;
use App\Team;

use function PHPStan\Testing\assertType;

function registered(User $user, ChildUser $child, User|Team $models, DynamicRelationModel $collision): void
{
    assertType('Illuminate\Database\Eloquent\Relations\HasMany<App\Account, App\User>', $user->registeredAccounts());
    assertType('App\AccountCollection<int, App\Account>', $user->registeredAccounts);
    assertType('Illuminate\Database\Eloquent\Relations\BelongsTo<App\Address, App\User, App\Address|null>', $user->registeredAddress());
    assertType('App\Address|null', $user->registeredAddress);
    assertType('int<0, max>', $user->registered_accounts_count);
    assertType('Illuminate\Database\Eloquent\Relations\HasMany<App\Account, App\ChildUser>', $child->registeredAccounts());
    assertType('Illuminate\Database\Eloquent\Relations\BelongsTo<App\Post, App\ChildUser, App\Post|null>', $child->registeredAddress());
    assertType('Illuminate\Database\Eloquent\Relations\HasMany<App\Post, App\ChildUser>', $child->registeredChildOnly());
    assertType('Illuminate\Database\Eloquent\Relations\HasMany<App\Account, App\DynamicRelationModel>', $collision->latest());
    assertType('Illuminate\Database\Eloquent\Relations\HasMany<App\Post, App\DynamicRelationModel>', $collision->registeredNative());
    assertType('Illuminate\Database\Eloquent\Collection<int, App\Post>', $collision->registeredNative);
    assertType('App\AccountCollection<int, App\Account>|Illuminate\Database\Eloquent\Collection<int, App\Post>', $models->registeredAccounts);
    assertType('Illuminate\Database\Eloquent\Relations\HasMany<App\Account, App\User>|Illuminate\Database\Eloquent\Relations\HasMany<App\Post, App\Team>', $models->registeredAccounts());
    assertType('Illuminate\Database\Eloquent\Builder<App\User>', User::with('registeredAccounts'));
    assertType('Illuminate\Database\Eloquent\Builder<App\User>', User::whereHas('registeredAccounts'));
    assertType('Illuminate\Database\Eloquent\Builder<App\User>', User::withCount('registeredAccounts'));
    assertType('App\AccountCollection<int, App\Account>', $user->getAttribute('registeredAccounts'));
    assertType('mixed', $user->registeredRecursive());
    assertType('mixed', $user->registeredCaptured());
    assertType('mixed', $user->registeredCaptured);
    assertType('Illuminate\Database\Eloquent\Relations\HasMany<App\Account, App\User>', $user->registeredScoped());

    User::query()->with(['registeredAccounts' => function ($q) {
        assertType('Illuminate\Database\Eloquent\Relations\HasMany<App\Account, App\User>', $q);
    }]);
}

/**
 * @param GenericRelationModel<int> $integers
 * @param GenericRelationModel<string> $strings
 */
function genericReceivers(GenericRelationModel $integers, GenericRelationModel $strings): void
{
    assertType('Illuminate\Database\Eloquent\Relations\HasMany<App\Account, App\GenericRelationModel<int>>', $integers->registeredAccounts());
    assertType('Illuminate\Database\Eloquent\Relations\HasMany<App\Account, App\GenericRelationModel<string>>', $strings->registeredAccounts());
}
