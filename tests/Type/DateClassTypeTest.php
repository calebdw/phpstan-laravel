<?php

declare(strict_types=1);

namespace Type;

use Carbon\CarbonImmutable;
use Illuminate\Support\DateFactory;
use PHPStan\Testing\TypeInferenceTestCase;
use PHPUnit\Framework\Attributes\DataProvider;

final class DateClassTypeTest extends TypeInferenceTestCase
{
    /** @return array<mixed> */
    public static function dataFileAsserts(): array
    {
        // The date helpers return the class that the application gave to Date::use().
        DateFactory::use(CarbonImmutable::class);

        try {
            return self::gatherAssertTypes(__DIR__ . '/data/date-helpers-immutable.php');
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
