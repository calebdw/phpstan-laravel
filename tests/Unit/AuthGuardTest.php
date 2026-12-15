<?php

declare(strict_types=1);

namespace Tests\Unit;

use Illuminate\Auth\SessionGuard;
use Illuminate\Auth\TokenGuard;
use Illuminate\Contracts\Auth\StatefulGuard;
use Illuminate\Support\Facades\Auth;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

use function auth;

class AuthGuardTest extends TestCase
{
    #[Test]
    public function it_changes_unnamed_guards_without_changing_explicit_guards(): void
    {
        $default = Auth::getDefaultDriver();

        try {
            Auth::shouldUse('web');
            self::assertInstanceOf(SessionGuard::class, auth()->guard());
            self::assertInstanceOf(StatefulGuard::class, Auth::guard(null));

            Auth::shouldUse('api');
            self::assertInstanceOf(TokenGuard::class, auth()->guard());
            self::assertNotInstanceOf(StatefulGuard::class, Auth::guard(null));
            self::assertInstanceOf(SessionGuard::class, Auth::guard('web'));
        } finally {
            Auth::shouldUse($default);
        }
    }
}
