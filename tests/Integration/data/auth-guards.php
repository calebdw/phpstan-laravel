<?php

namespace AuthGuardsIntegration;

use App\User;
use Illuminate\Contracts\Auth\StatefulGuard;
use Illuminate\Support\Facades\Auth;

function isTokenAuthenticated(): bool
{
    return ! auth()->guard() instanceof StatefulGuard;
}

function namedGuard(User $user): void
{
    Auth::guard('web')->login($user);
    auth('web')->logout();
}

function narrowedGuard(User $user): void
{
    $guard = auth()->guard();

    if ($guard instanceof StatefulGuard) {
        $guard->login($user);
        $guard->logout();
    }
}

function unnamedGuard(User $user): void
{
    Auth::guard()->login($user);
    auth()->guard()->logout();
}
