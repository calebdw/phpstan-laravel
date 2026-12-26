<?php

declare(strict_types=1);

namespace Type;

use App\CustomCarbon;
use Carbon\CarbonImmutable;
use Illuminate\Support\DateFactory;
use PHPStan\Testing\TypeInferenceTestCase;
use PHPUnit\Framework\Attributes\DataProvider;

final class DateClassTypeTest extends TypeInferenceTestCase
{
    /** @return array<mixed> */
    public static function dataFileAsserts(): array
    {
        DateFactory::use(CarbonImmutable::class);

        try {
            $asserts = self::gatherAssertTypes(__DIR__ . '/data/date-helpers-immutable.php');

            DateFactory::use(CustomCarbon::class);

            return [...$asserts, ...self::gatherAssertTypes(__DIR__ . '/data/date-helpers-custom.php')];
        } finally {
            DateFactory::useDefault();
        }
    }

    #[DataProvider('dataFileAsserts')]
    public function testFileAsserts(string $assertType, string $file, mixed ...$args): void
    {
        $this->assertFileAsserts($assertType, $file, ...$args);
    }

    /** @return string[] */
    public static function getAdditionalConfigFiles(): array
    {
        return [__DIR__ . '/data/config-with-migrations.neon'];
    }
}
