<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\ConditionalCallbackResource;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class ResourceConditionalCallbacksTest extends TestCase
{
    #[DataProvider('conditionals')]
    public function testValueCallbacksReceiveTheLoadedValue(string $method, string $property): void
    {
        $model = new class extends Model {
        };
        $value = match ($method) {
            'whenLoaded' => new Collection(),
            'whenCounted' => 0,
            'whenExistsLoaded' => false,
            'whenAggregated' => '12.50',
            default => 'present',
        };
        $model->setRawAttributes([$property => $value]);
        $model->setRelation('items', $value);
        $resource = new ConditionalCallbackResource($model);
        $callback = static function (mixed ...$arguments) use ($value): string {
            self::assertSame([$value], $arguments);

            return 'value';
        };
        $default  = static function (): never {
            self::fail('The default callback must not run for a loaded value.');
        };

        self::assertSame('value', $resource->conditional($method, $callback, $default));
    }

    #[DataProvider('conditionals')]
    public function testNullHandlingMatchesTheConditional(string $method, string $property): void
    {
        $model = new class extends Model {
        };
        $model->setRawAttributes([$property => null]);
        $model->setRelation('items', null);
        $resource = new ConditionalCallbackResource($model);
        $called   = false;
        $callback = static function (mixed ...$arguments) use (&$called): string {
            $called = true;
            self::assertSame([null], $arguments);

            return 'value';
        };
        $default  = static function (): never {
            self::fail('The default callback must not run for a loaded null.');
        };

        self::assertSame($method === 'whenHas' ? 'value' : null, $resource->conditional($method, $callback, $default));
        self::assertSame($method === 'whenHas', $called);
    }

    #[DataProvider('conditionals')]
    public function testDefaultsReceiveNoArguments(string $method, string $property): void
    {
        $model = new class extends Model {
        };
        self::assertArrayNotHasKey($property, $model->getAttributes());

        $resource = new ConditionalCallbackResource($model);
        $callback = static function (): never {
            self::fail('The value callback must not run for a missing value.');
        };
        $default  = static function (mixed ...$arguments): string {
            self::assertSame([], $arguments);

            return 'default';
        };

        self::assertSame('default', $resource->conditional($method, $callback, $default));
    }

    /** @return iterable<string, array{string, string}> */
    public static function conditionals(): iterable
    {
        yield 'relationship' => ['whenLoaded', 'items'];
        yield 'attribute' => ['whenHas', 'items'];
        yield 'count' => ['whenCounted', 'items_count'];
        yield 'existence' => ['whenExistsLoaded', 'items_exists'];
        yield 'aggregate' => ['whenAggregated', 'items_avg_price'];
    }
}
