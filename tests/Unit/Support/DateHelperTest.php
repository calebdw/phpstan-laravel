<?php

declare(strict_types=1);

namespace Tests\Unit\Support;

use App\CustomCarbon;
use CalebDW\PhpstanLaravel\Support\DateHelper;
use CalebDW\PhpstanLaravel\Support\ModelCastHelper;
use CalebDW\PhpstanLaravel\Support\ModelHelper;
use Carbon\Carbon as BaseCarbon;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;
use Illuminate\Support\DateFactory;
use PHPStan\Testing\PHPStanTestCase;
use PHPStan\Type\StringType;
use PHPUnit\Framework\Attributes\DataProvider;

final class DateHelperTest extends PHPStanTestCase
{
    /** @param class-string|null $class */
    #[DataProvider('dateClasses')]
    public function testModelDateTypesMatchRuntime(string|null $class): void
    {
        $dateHelper = new DateHelper();
        $provider   = self::createReflectionProvider();
        $helper     = new ModelCastHelper($provider, new ModelHelper($provider), $dateHelper);
        $model      = new class extends Model {
        };
        $model->setDateFormat('Y-m-d H:i:s');

        try {
            DateFactory::useDefault();

            if ($class !== null) {
                DateFactory::use($class);
            }

            self::assertSame($dateHelper->getType(), $helper->getReadableType('datetime', new StringType()));

            foreach (['date', 'datetime', 'immutable_date', 'immutable_datetime'] as $cast) {
                $model->mergeCasts(['test_date' => $cast]);
                $model->setRawAttributes(['test_date' => '2026-12-26 12:34:56']);
                $value = $model->getAttribute('test_date');
                $type  = $helper->getReadableType($cast, new StringType());

                self::assertSame([$value::class], $type->getObjectClassNames());

                $model->setRawAttributes(['test_date' => null]);
                self::assertNull($model->getAttribute('test_date'));
            }

            foreach (['created_at', 'updated_at'] as $key) {
                $model->setRawAttributes([$key => '2026-12-26 12:34:56']);
                $value = $model->getAttribute($key);

                self::assertSame([$value::class], $dateHelper->getType()->getObjectClassNames());
            }
        } finally {
            DateFactory::useDefault();
        }
    }

    /** @return iterable<string, array{class-string|null}> */
    public static function dateClasses(): iterable
    {
        yield 'default' => [null];
        yield 'Illuminate Carbon' => [Carbon::class];
        yield 'base Carbon' => [BaseCarbon::class];
        yield 'immutable Carbon' => [CarbonImmutable::class];
        yield 'custom Carbon' => [CustomCarbon::class];
    }

    public function testCacheFollowsTheConfiguredDateClass(): void
    {
        $helper = new DateHelper();

        try {
            DateFactory::useDefault();
            $default = $helper->getType();
            self::assertSame(Carbon::class, $default->getClassName());
            self::assertSame($default, $helper->getType());

            DateFactory::use(CarbonImmutable::class);
            $immutable = $helper->getType();
            self::assertSame(CarbonImmutable::class, $immutable->getClassName());
            self::assertSame($immutable, $helper->getType());

            DateFactory::use(CustomCarbon::class);
            $custom = $helper->getType();
            self::assertSame(CustomCarbon::class, $custom->getClassName());
            self::assertSame($custom, $helper->getType());

            DateFactory::use(CarbonImmutable::class);
            self::assertSame($immutable, $helper->getType());

            DateFactory::useDefault();
            self::assertSame($default, $helper->getType());
        } finally {
            DateFactory::useDefault();
        }
    }
}
