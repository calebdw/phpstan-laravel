<?php

declare(strict_types=1);

namespace Tests\Unit\Support;

use CalebDW\PhpstanLaravel\Support\ResourceCollectionHelper;
use Illuminate\Database\Eloquent\Collection as EloquentCollection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Pagination\CursorPaginator;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Pagination\Paginator;
use Illuminate\Support\Collection;
use LogicException;
use PHPStan\Testing\PHPStanTestCase;
use PHPStan\Type\ConstantTypeHelper;
use PHPStan\Type\Generic\GenericObjectType;
use PHPStan\Type\IntegerType;
use PHPStan\Type\ObjectType;
use PHPStan\Type\StringType;
use PHPUnit\Framework\Attributes\DataProvider;
use ResourceCollectionDiscovery\Models\Alternate;
use ResourceCollectionDiscovery\Models\Attributed;
use ResourceCollectionDiscovery\Models\MissingAttribute;
use ResourceCollectionDiscovery\Models\Project;
use ResourceCollectionDiscovery\Models\Report;
use ResourceCollections\Attributed as ExplicitCollection;
use ResourceCollections\CustomFactoryResource;
use ResourceCollections\CustomNewCollectionResource;
use ResourceCollections\Department;
use ResourceCollections\DepartmentResource;
use ResourceCollections\GenericAttributed;

use function collect;
use function Orchestra\Testbench\laravel_version_compare;

final class ResourceCollectionHelperTest extends PHPStanTestCase
{
    /**
     * @param class-string<Model> $model
     * @param class-string        $receiver
     */
    #[DataProvider('discoveryCases')]
    public function testDiscoveryMatchesRuntime(string $model, string $receiver, bool $empty): void
    {
        $items = $empty ? [] : [new $model()];
        $input = match ($receiver) {
            Paginator::class => new Paginator($items, 10),
            LengthAwarePaginator::class => new LengthAwarePaginator($items, 1, 10),
            CursorPaginator::class => new CursorPaginator($items, 10),
            default => new $receiver($items),
        };
        $class    = self::createReflectionProvider()->getClass($receiver);
        $type     = new GenericObjectType($receiver, [new IntegerType(), new ObjectType($model)]);
        $helper   = self::getContainer()->getByType(ResourceCollectionHelper::class);
        $inferred = $helper->discover($type, $class);
        $actual   = $input->toResourceCollection();

        self::assertNotNull($inferred);
        self::assertSame($inferred, $helper->discover($type, $class));
        self::assertTrue(collect($inferred->getObjectClassNames())->contains(static fn ($c) => $actual instanceof $c));

        foreach ($actual as $key => $value) {
            self::assertTrue($inferred->getIterableKeyType()->isSuperTypeOf(ConstantTypeHelper::getTypeFromValue($key))->yes());
            self::assertTrue($inferred->getIterableValueType()->isSuperTypeOf(new ObjectType($value::class))->yes());
        }
    }

    /** @return iterable<string, array{class-string<Model>, class-string, bool}> */
    public static function discoveryCases(): iterable
    {
        foreach ([Department::class, ExplicitCollection::class, GenericAttributed::class, Project::class, Report::class, Alternate::class, Attributed::class, MissingAttribute::class] as $model) {
            foreach ([Collection::class, EloquentCollection::class, Paginator::class, LengthAwarePaginator::class, CursorPaginator::class] as $receiver) {
                foreach ([false, true] as $empty) {
                    yield $model . ' ' . $receiver . ($empty ? ' empty' : ' loaded') => [$model, $receiver, $empty];
                }
            }
        }
    }

    /** @param class-string $resource */
    #[DataProvider('factories')]
    public function testFactoriesMatchRuntime(string $resource): void
    {
        $helper   = self::getContainer()->getByType(ResourceCollectionHelper::class);
        $type     = new GenericObjectType(Collection::class, [new IntegerType(), new ObjectType(Department::class)]);
        $inferred = $helper->fromResourceClass($resource, $type);
        $actual   = $resource::collection(new Collection([new Department()]));

        self::assertNotNull($inferred);
        self::assertSame($inferred, $helper->fromResourceClass($resource, $type));
        self::assertTrue(collect($inferred->getObjectClassNames())->contains(static fn ($c) => $actual instanceof $c));

        foreach ($actual as $value) {
            self::assertTrue($inferred->getIterableValueType()->isSuperTypeOf(new ObjectType($value::class))->yes());
        }
    }

    /** @return iterable<array{class-string}> */
    public static function factories(): iterable
    {
        yield [DepartmentResource::class];
        yield [CustomFactoryResource::class];
        yield [CustomNewCollectionResource::class];
    }

    public function testExplicitResourcesPreserveStringKeys(): void
    {
        $helper   = self::getContainer()->getByType(ResourceCollectionHelper::class);
        $type     = new GenericObjectType(Collection::class, [new StringType(), new ObjectType(Department::class)]);
        $inferred = $helper->fromResourceClass(DepartmentResource::class, $type);
        $actual   = (new Collection(['first' => new Department()]))->toResourceCollection(DepartmentResource::class);

        self::assertNotNull($inferred);

        foreach ($actual as $key => $value) {
            self::assertSame('first', $key);
            self::assertTrue($inferred->getIterableKeyType()->isSuperTypeOf(ConstantTypeHelper::getTypeFromValue($key))->yes());
            self::assertInstanceOf(DepartmentResource::class, $value);
        }
    }

    public function testKeyedDiscoveryMatchesLaravelVersion(): void
    {
        $collection = new Collection(['first' => new Department()]);

        if (laravel_version_compare('13.40.0', '<')) {
            $this->expectException(LogicException::class);
            $collection->toResourceCollection();

            return;
        }

        $resources = $collection->toResourceCollection();

        self::assertNotNull($resources->collection);
        self::assertSame(['first'], $resources->collection->keys()->all());
        self::assertInstanceOf(DepartmentResource::class, $resources->collection->get('first'));
    }

    /** @return list<string> */
    public static function getAdditionalConfigFiles(): array
    {
        return [__DIR__ . '/../../Type/data/config-with-migrations.neon'];
    }
}
