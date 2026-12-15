<?php

declare(strict_types=1);

namespace Tests\Unit\Support;

use CalebDW\PhpstanLaravel\Support\AuthHelper;
use CalebDW\PhpstanLaravel\Support\ContainerHelper;
use CalebDW\PhpstanLaravel\Support\TypeHelper;
use Illuminate\Auth\SessionGuard;
use Illuminate\Auth\TokenGuard;
use Illuminate\Contracts\Auth\Guard;
use PHPStan\Testing\PHPStanTestCase;
use PHPStan\Type\VerbosityLevel;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;

use function array_flip;
use function array_intersect_key;

class AuthHelperTest extends PHPStanTestCase
{
    /** @return list<string> */
    public static function getAdditionalConfigFiles(): array
    {
        return [__DIR__ . '/../../../extension.neon'];
    }

    /** @param list<string> $names */
    #[Test]
    #[DataProvider('configuredGuards')]
    public function it_covers_every_configured_guard(array $names, string $expected): void
    {
        $containerHelper = self::getContainer()->getByType(ContainerHelper::class);
        $config          = $containerHelper->getConfigRepository();
        self::assertNotNull($config);
        $guards = $config->get('auth.guards');

        try {
            $configured = $guards + ['unresolved' => ['driver' => 'unregistered']];
            $config->set('auth.guards', array_intersect_key($configured, array_flip($names)));
            $helper = new AuthHelper(
                self::createReflectionProvider(),
                $containerHelper,
                self::getContainer()->getByType(TypeHelper::class),
            );

            self::assertSame($expected, $helper->getGuardType()->describe(VerbosityLevel::precise()));
            self::assertSame(Guard::class, $helper->getGuardType('unknown')->describe(VerbosityLevel::precise()));
        } finally {
            $config->set('auth.guards', $guards);
        }
    }

    /** @return iterable<array{list<string>, string}> */
    public static function configuredGuards(): iterable
    {
        yield 'none' => [[], Guard::class];
        yield 'session only' => [['web'], SessionGuard::class];
        yield 'token only' => [['api'], TokenGuard::class];
        yield 'session and token' => [['web', 'api'], SessionGuard::class . '|' . TokenGuard::class];
        yield 'unresolved driver' => [['unresolved'], Guard::class];
        yield 'resolved and unresolved drivers' => [['web', 'unresolved'], Guard::class];
    }
}
