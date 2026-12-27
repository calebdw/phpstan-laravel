<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Account;
use App\AttributedRouteKeyModel;
use App\GenericRouteKeyModel;
use App\HashedRouteKeyModel;
use App\SlugModel;
use App\UuidModel;
use Illuminate\Database\Eloquent\Model;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

use function Orchestra\Testbench\laravel_version_compare;

final class ModelRouteKeyTest extends TestCase
{
    /** @param class-string<Model> $class */
    #[DataProvider('routeKeys')]
    public function testRouteKeyReadsTheConfiguredAttribute(string $class, string $attribute, int|string $value): void
    {
        $model = new $class();

        self::assertNull($model->getRouteKey());

        $model->setRawAttributes([$attribute => $value]);

        self::assertSame($value, $model->getRouteKey());
    }

    public function testOverrideDoesNotRequireAnAttribute(): void
    {
        self::assertSame('hashed', (new HashedRouteKeyModel())->getRouteKey());
    }

    /** @return iterable<string, array{class-string<Model>, string, int|string}> */
    public static function routeKeys(): iterable
    {
        yield 'integer primary key' => [Account::class, 'id', 42];
        yield 'string primary key' => [UuidModel::class, 'id', 'route-uuid'];
        yield 'slug' => [SlugModel::class, 'slug', 'article-slug'];
        yield 'generic string' => [GenericRouteKeyModel::class, 'slug', 'article-slug'];
        yield 'generic integer' => [GenericRouteKeyModel::class, 'slug', 42];

        if (! laravel_version_compare('13.0.0', '>=')) {
            return;
        }

        yield 'route key attribute' => [AttributedRouteKeyModel::class, 'slug', 'attribute-slug'];
    }
}
