<?php

declare(strict_types=1);

namespace RequestObject;

use Illuminate\Http\Request;

use function PHPStan\Testing\assertType;

function test(Request $request): void
{
    assertType('App\Admin|App\User|null', $request->user());
    assertType('App\User|null', $request->user('web'));
    assertType('App\Admin|null', $request->user('admin'));
    assertType('App\Admin|App\User|null', $request->user(null));
}

/** @param 'web'|null $guard */
function testNullableGuard(Request $request, string|null $guard): void
{
    assertType('App\Admin|App\User|null', $request->user($guard));
}

/** @param 'admin'|'web' $guard */
function testGuardUnion(Request $request, string $guard): void
{
    assertType('App\Admin|App\User|null', $request->user($guard));
}
