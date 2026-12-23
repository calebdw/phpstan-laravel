<?php

declare(strict_types=1);

namespace ModelKeyedChunks;

use App\User;

use function PHPStan\Testing\assertType;

function test(User $user): void
{
    User::query()->chunkByIdDesc(10, fn ($c) => assertType('Illuminate\Database\Eloquent\Collection<int, App\User>', $c), 'id');
    User::query()->eachById(fn ($u) => assertType('App\User', $u), 10, 'id');
    assertType('Illuminate\Support\LazyCollection<int, App\User>', User::query()->lazyById(10, 'users.id', 'cursor'));
    assertType('Illuminate\Support\LazyCollection<int, App\User>', User::query()->lazyByIdDesc(10, null));
    assertType('Illuminate\Support\LazyCollection<int, App\Role&object{pivot: Illuminate\Database\Eloquent\Relations\Pivot}>', $user->roles()->lazyById(10, 'roles.id'));
}
