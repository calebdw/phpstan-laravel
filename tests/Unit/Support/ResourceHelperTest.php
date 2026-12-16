<?php

declare(strict_types=1);

namespace Tests\Unit\Support;

use CalebDW\PhpstanLaravel\Support\ResourceHelper;
use Illuminate\Database\Eloquent\Model;
use ModelToResource\Department;
use ModelToResource\Other;
use PHPStan\Testing\PHPStanTestCase;
use PHPUnit\Framework\Attributes\DataProvider;
use ResourceDiscovery\Models\Child;
use ResourceDiscovery\Models\MissingAttribute;
use ResourceDiscovery\Models\Nested\Member;
use ResourceDiscovery\Models\Nested\Member\Member\Member as RepeatedName;
use ResourceDiscovery\Models\ParentModel;
use ResourceDiscovery\Models\Team;

final class ResourceHelperTest extends PHPStanTestCase
{
    /** @param class-string<Model> $model */
    #[DataProvider('models')]
    public function testDiscoveryMatchesRuntime(string $model): void
    {
        $class    = self::createReflectionProvider()->getClass($model);
        $helper   = self::getContainer()->getByType(ResourceHelper::class);
        $inferred = $helper->defaultResource($class);
        $resource = (new $model())->toResource();

        self::assertNotNull($inferred);
        self::assertSame([$resource::class], $inferred->getObjectClassNames());
        self::assertSame($inferred, $helper->defaultResource($class));
        self::assertSame($inferred, $helper->resourceType($resource::class));
    }

    /** @return iterable<string, array{class-string<Model>}> */
    public static function models(): iterable
    {
        yield 'attribute' => [Department::class];
        yield 'named attribute' => [Other::class];
        yield 'convention' => [Team::class];
        yield 'nested convention' => [Member::class];
        yield 'repeated model name' => [RepeatedName::class];
        yield 'missing attribute class' => [MissingAttribute::class];
        yield 'parent attribute' => [ParentModel::class];
        yield 'child convention' => [Child::class];
    }

    /** @return list<string> */
    public static function getAdditionalConfigFiles(): array
    {
        return [__DIR__ . '/../../Type/data/config-with-migrations.neon'];
    }
}
