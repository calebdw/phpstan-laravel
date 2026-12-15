<?php

declare(strict_types=1);

namespace Tests\Integration;

use PHPStan\Testing\PHPStanTestCase;
use PHPUnit\Framework\Attributes\Test;

final class CollectionFilterBleedingEdgeTest extends PHPStanTestCase
{
    use AnalysesFile;

    #[Test]
    public function it_widens_filtered_templates_to_the_declared_return_type(): void
    {
        $errors = $this->analyse(__DIR__ . '/data/collection-filter-bleeding-edge.php');

        $this->assertNoErrors($errors);
    }

    /** @return string[] */
    public static function getAdditionalConfigFiles(): array
    {
        return [__DIR__ . '/data/config-bleeding-edge.neon'];
    }
}
