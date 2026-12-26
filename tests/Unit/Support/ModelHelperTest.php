<?php

declare(strict_types=1);

namespace Tests\Unit\Support;

use CalebDW\PhpstanLaravel\Support\ModelHelper;
use PHPStan\PhpDoc\TypeStringResolver;
use PHPStan\Testing\PHPStanTestCase;
use PHPStan\Type\VerbosityLevel;
use PHPUnit\Framework\Attributes\DataProvider;

final class ModelHelperTest extends PHPStanTestCase
{
    #[DataProvider('routeKeyTypes')]
    public function testRouteKeyType(string $description, string|null $expected): void
    {
        $helper   = new ModelHelper(self::createReflectionProvider());
        $receiver = self::getContainer()->getByType(TypeStringResolver::class)->resolve($description);
        $type     = $helper->getModelRouteKeyType($receiver);

        self::assertSame($expected, $type?->describe(VerbosityLevel::precise()));
    }

    /** @return iterable<string, array{string, string|null}> */
    public static function routeKeyTypes(): iterable
    {
        yield 'primary key' => ['App\User', 'int'];
        yield 'slug' => ['App\SlugModel', 'string'];
        yield 'model union' => ['App\User|App\SlugModel', 'int|string'];
        yield 'generic attribute' => ["App\GenericRouteKeyModel<'slug'>", "'slug'"];
        yield 'generic model union' => ["App\User|App\GenericRouteKeyModel<'slug'>", "'slug'|int"];
        yield 'unknown model' => ['Illuminate\Database\Eloquent\Model', null];
        yield 'partly unknown union' => ['Illuminate\Database\Eloquent\Model|App\SlugModel', null];
        yield 'unavailable metadata' => ['App\ThrowingRouteKeyModel', null];
    }

    /** @return string[] */
    public static function getAdditionalConfigFiles(): array
    {
        return [__DIR__ . '/../../Type/data/config-with-migrations.neon'];
    }
}
