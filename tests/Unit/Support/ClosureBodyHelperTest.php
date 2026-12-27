<?php

declare(strict_types=1);

namespace Tests\Unit\Support;

use App\User;
use CalebDW\PhpstanLaravel\Support\ClosureBodyHelper;
use Error;
use PHPStan\Analyser\ScopeFactory;
use PHPStan\Parser\Parser;
use PHPStan\Testing\PHPStanTestCase;
use PHPUnit\Framework\Attributes\DataProvider;
use RuntimeException;
use Throwable;

final class ClosureBodyHelperTest extends PHPStanTestCase
{
    #[DataProvider('failures')]
    public function testSourceFailuresAreCached(Throwable $failure): void
    {
        $parser = $this->createMock(Parser::class);
        $parser->expects(self::once())->method('parseFile')->with(__FILE__)->willThrowException($failure);

        $provider = self::createReflectionProvider();
        $helper   = new ClosureBodyHelper(
            self::getContainer()->getByType(ScopeFactory::class),
            $parser,
            $provider,
        );
        $class    = $provider->getClass(User::class);
        $closure  = static fn () => 1;

        self::assertNull($helper->resolveMacro($closure, $class, 'failedSource'));
        self::assertNull($helper->resolveMacro($closure, $class, 'failedSource'));
    }

    /** @return iterable<string, array{Throwable}> */
    public static function failures(): iterable
    {
        yield 'exception' => [new RuntimeException('Source unavailable.')];
        yield 'error' => [new Error('Source unavailable.')];
    }

    /** @return list<string> */
    public static function getAdditionalConfigFiles(): array
    {
        return [__DIR__ . '/../../Type/data/config-with-migrations.neon'];
    }
}
