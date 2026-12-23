<?php

declare(strict_types=1);

namespace ModelPropertyCreateFind;

use App\User;

use function PHPStan\Testing\assertType;

function test(User $user): void
{
    assertType('App\User', User::factory()->createQuietly(['name' => 'Ada']));
    assertType('Illuminate\Database\Eloquent\Collection<int, App\User>', User::factory()->count(2)->createQuietly());
    assertType('App\Role&object{pivot: Illuminate\Database\Eloquent\Relations\Pivot}', $user->roles()->findSole(1, ['name']));
    assertType('(App\Role&object{pivot: Illuminate\Database\Eloquent\Relations\Pivot})|false', $user->roles()->findOr(1, 'name', fn () => false));
    assertType('(App\Role&object{pivot: Illuminate\Database\Eloquent\Relations\Pivot})|false', $user->roles()->firstOr(['name'], fn () => false));
}
