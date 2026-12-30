<?php

declare(strict_types=1);

namespace Tests\Unit;

use Illuminate\Database\Eloquent\Collection as EloquentCollection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Collection;
use Illuminate\Support\LazyCollection;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

use function array_is_list;
use function array_keys;
use function array_values;
use function count;

final class CollectionListAllTest extends TestCase
{
    /** @param class-string $class */
    #[DataProvider('collections')]
    public function testReindexingProducesLists(string $class, bool $empty): void
    {
        $model      = new class extends Model {
        };
        $items      = $empty ? [] : [5 => $model, 'named' => $model, 12 => $model];
        $collection = new $class($items);
        $keys       = $collection->keys()->all();
        $values     = $collection->values()->all();
        $plucked    = $collection->pluck('id')->all();

        self::assertTrue(array_is_list($keys));
        self::assertTrue(array_is_list($values));
        self::assertTrue(array_is_list($plucked));
        self::assertCount(count($items), $plucked);
        self::assertSame(array_keys($items), $keys);
        self::assertSame(array_values($items), $values);
    }

    /** @return iterable<string, array{class-string, bool}> */
    public static function collections(): iterable
    {
        foreach ([Collection::class, LazyCollection::class, EloquentCollection::class] as $class) {
            foreach ([false, true] as $empty) {
                yield $class . ($empty ? ' empty' : ' sparse') => [$class, $empty];
            }
        }
    }
}
