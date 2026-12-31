<?php

namespace Auth;

use App\CustomGuard;
use App\User;
use Illuminate\Auth\SessionGuard;
use Illuminate\Auth\TokenGuard;
use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Contracts\Auth\Guard;
use Illuminate\Contracts\Auth\StatefulGuard;
use Illuminate\Support\Facades\Auth;

use function PHPStan\Testing\assertType;

function test(User $user): void
{
    assertType('App\Admin|App\User|null', Auth::user());
    assertType('App\Admin|App\User', Auth::authenticate());
    assertType('bool', Auth::check());
    assertType('int|string|null', Auth::id());
    assertType('null', Auth::guard('web')->logout());
    assertType('null', Auth::guard('web')->login($user));

    assertType('App\CustomGuard|Illuminate\Auth\SessionGuard|Illuminate\Auth\TokenGuard', Auth::guard());
    assertType(SessionGuard::class, Auth::guard('web'));
    assertType(SessionGuard::class, Auth::guard('admin'));
    assertType(TokenGuard::class, Auth::guard('api'));
    assertType(CustomGuard::class, Auth::guard('custom'));
    assertType(Guard::class, Auth::guard('unknown'));
    assertType('App\CustomGuard|Illuminate\Auth\SessionGuard|Illuminate\Auth\TokenGuard', Auth::guard($user->name));

    assertType('App\User|null', Auth::guard('web')->user());
    assertType('App\User', Auth::guard('web')->authenticate());
    assertType('App\Admin|null', Auth::guard('admin')->user());
    assertType('App\Admin', Auth::guard('admin')->authenticate());
    assertType('App\User|null', Auth::guard('api')->user());
    assertType('App\User', Auth::guard('api')->authenticate());

    assertType('App\User|null', Auth::guard('custom')->user());
    assertType('App\User', Auth::guard('custom')->authenticate());
    assertType('int', Auth::guard('custom')->customGuardMethod());

    assertType('int|string|null', Auth::guard('web')->id());
    assertType(Authenticatable::class . '|null', Auth::guard('unknown')->user());
}

/** @param 'api'|'custom' $guard */
function testGuardUnion(string $guard): void
{
    assertType('App\CustomGuard|Illuminate\Auth\TokenGuard', Auth::guard($guard));
    assertType('App\User|null', Auth::guard($guard)->user());
}

function testUnnamedGuards(): void
{
    assertType('App\CustomGuard|Illuminate\Auth\SessionGuard|Illuminate\Auth\TokenGuard', Auth::guard(null));
    assertType('App\CustomGuard|Illuminate\Auth\SessionGuard|Illuminate\Auth\TokenGuard', auth()->guard());
    assertType('App\CustomGuard|Illuminate\Auth\SessionGuard|Illuminate\Auth\TokenGuard', auth()->guard(name: null));
    assertType('App\Admin|App\User|null', Auth::guard(null)->user());
    assertType('App\Admin|App\User', auth()->guard(null)->authenticate());
    assertType('Illuminate\Auth\AuthManager', auth(null));
    assertType('Illuminate\Auth\AuthManager', auth(guard: null));

    $guard = auth()->guard();
    assertType('bool', $guard instanceof StatefulGuard);

    if ($guard instanceof StatefulGuard) {
        assertType('App\CustomGuard|Illuminate\Auth\SessionGuard|(Illuminate\Auth\TokenGuard&Illuminate\Contracts\Auth\StatefulGuard)', $guard);
        assertType('null', $guard->logout());
    }
}

/** @param 'api'|null $guard */
function testNullableGuard(string|null $guard): void
{
    assertType('App\CustomGuard|Illuminate\Auth\SessionGuard|Illuminate\Auth\TokenGuard', Auth::guard($guard));
    assertType('App\CustomGuard|Illuminate\Auth\SessionGuard|Illuminate\Auth\TokenGuard', auth()->guard($guard));
    assertType('App\Admin|App\User|null', Auth::guard($guard)->user());
    assertType('App\Admin|App\User', auth()->guard($guard)->authenticate());
    assertType('Illuminate\Auth\AuthManager|Illuminate\Auth\TokenGuard', auth($guard));
}

function testDynamicGuard(string $guard): void
{
    assertType('App\CustomGuard|Illuminate\Auth\SessionGuard|Illuminate\Auth\TokenGuard', Auth::guard($guard));
    assertType('App\CustomGuard|Illuminate\Auth\SessionGuard|Illuminate\Auth\TokenGuard', auth($guard));
    assertType('App\Admin|App\User|null', Auth::guard($guard)->user());
}

enum GuardName: string
{
    case Web = 'web';
    case Api = 'api';
}

enum PureGuardName
{
    case admin;
    case custom;
}

function testEnumGuard(User $user, GuardName $guard, GuardName|null $nullableGuard): void
{
    assertType(SessionGuard::class, Auth::guard(GuardName::Web));
    assertType(TokenGuard::class, auth(GuardName::Api));
    assertType(SessionGuard::class, auth()->guard(GuardName::Web));
    assertType(SessionGuard::class, Auth::guard(PureGuardName::admin));
    assertType(CustomGuard::class, Auth::guard(PureGuardName::custom));
    assertType('Illuminate\Auth\SessionGuard|Illuminate\Auth\TokenGuard', Auth::guard($guard));
    assertType('App\CustomGuard|Illuminate\Auth\SessionGuard|Illuminate\Auth\TokenGuard', Auth::guard($nullableGuard));

    assertType('null', auth()->guard(GuardName::Web)->login($user));
    assertType('App\User|null', Auth::guard(GuardName::Web)->user());
    assertType('App\Admin', Auth::guard(PureGuardName::admin)->authenticate());
}
