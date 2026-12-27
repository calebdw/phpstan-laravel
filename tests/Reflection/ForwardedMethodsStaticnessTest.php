<?php

declare(strict_types=1);

namespace Tests\Reflection;

use Illuminate\Auth\AuthManager;
use Illuminate\Contracts\Auth\Factory;
use Illuminate\Contracts\Foundation\Application;
use Illuminate\Session\SessionManager;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;
use PHPStan\Analyser\OutOfClassScope;
use PHPStan\Testing\PHPStanTestCase;
use PHPUnit\Framework\Attributes\DataProvider;

final class ForwardedMethodsStaticnessTest extends PHPStanTestCase
{
    /** @param class-string $class */
    #[DataProvider('methods')]
    public function testForwardingPreservesStaticness(string $class, string $method, bool $static): void
    {
        $reflection = self::createReflectionProvider()->getClass($class);

        self::assertTrue($reflection->hasMethod($method));
        self::assertSame($static, $reflection->getMethod($method, new OutOfClassScope())->isStatic());
    }

    /** @return iterable<string, array{class-string, string, bool}> */
    public static function methods(): iterable
    {
        yield 'application instance' => [Application::class, 'getCachedConfigPath', false];
        yield 'application static' => [Application::class, 'inferBasePath', true];
        yield 'session manager' => [SessionManager::class, 'has', false];
        yield 'auth contract' => [Factory::class, 'login', false];
        yield 'auth manager' => [AuthManager::class, 'login', false];
        yield 'auth facade' => [Auth::class, 'login', true];
        yield 'storage facade' => [Storage::class, 'exists', true];
    }

    /** @return list<string> */
    public static function getAdditionalConfigFiles(): array
    {
        return [__DIR__ . '/../Type/data/config-with-migrations.neon'];
    }
}
