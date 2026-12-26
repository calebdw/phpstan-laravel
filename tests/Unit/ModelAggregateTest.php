<?php

declare(strict_types=1);

namespace Tests\Unit;

use DateTimeInterface;
use Illuminate\Database\ConnectionResolver;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\SQLiteConnection;
use PDO;
use PHPUnit\Framework\TestCase;

use function in_array;
use function strtoupper;

final class ModelAggregateTest extends TestCase
{
    public function testRawResultsAndEmptySetDefaults(): void
    {
        if (! in_array('sqlite', PDO::getAvailableDrivers(), true)) {
            self::markTestSkipped('The SQLite PDO driver is required.');
        }

        $connection = new SQLiteConnection(new PDO('sqlite::memory:'));
        $connection->statement('CREATE TABLE aggregate_values (id INTEGER, name TEXT, occurred_at DATETIME, enabled BOOLEAN, amount DECIMAL(10, 2))');
        $connection->table('aggregate_values')->insert([
            ['id' => 1, 'name' => 'alpha', 'occurred_at' => '2026-12-25 12:00:00', 'enabled' => 0, 'amount' => 1.5],
            ['id' => 2, 'name' => 'zeta', 'occurred_at' => '2026-12-26 12:00:00', 'enabled' => 1, 'amount' => 2.5],
        ]);
        $previous = Model::getConnectionResolver();
        $resolver = new ConnectionResolver(['aggregate-test' => $connection]);
        $resolver->setDefaultConnection('aggregate-test');
        Model::setConnectionResolver($resolver);

        try {
            $model = new class extends Model {
                public function getNameAttribute(string $value): string
                {
                    return strtoupper($value);
                }
            };
            $model->setTable('aggregate_values');
            $model->mergeCasts(['occurred_at' => 'datetime', 'enabled' => 'boolean', 'amount' => 'decimal:2']);
            $query = $model->newQuery();

            self::assertInstanceOf(DateTimeInterface::class, $query->value('occurred_at'));
            self::assertSame('2026-12-26 12:00:00', $query->max('occurred_at'));
            self::assertSame(false, $query->value('enabled'));
            self::assertSame(1, $query->max('enabled'));
            self::assertSame('ALPHA', $query->value('name'));
            self::assertSame('alpha', $query->min('name'));
            self::assertSame(2, $query->aggregate('max', ['id']));
            self::assertSame(3, $query->aggregate('sum', ['id']));
            self::assertSame(1.5, $query->aggregate('avg', ['id']));
            self::assertSame(2, $query->aggregate('count'));

            $empty = $model->newQuery()->whereRaw('0 = 1');

            self::assertNull($empty->min('id'));
            self::assertNull($empty->max('id'));
            self::assertSame(0, $empty->sum('id'));
            self::assertNull($empty->avg('id'));
            self::assertNull($empty->average('id'));
            self::assertSame(0, $empty->count());
            self::assertSame(0, $empty->numericAggregate('min', ['id']));
            self::assertNull($empty->aggregate('sum', ['id']));
            self::assertSame(0, $empty->aggregate('count'));
            self::assertNull($empty->groupBy('enabled')->aggregate('count'));
        } finally {
            if ($previous === null) {
                Model::unsetConnectionResolver();
            } else {
                Model::setConnectionResolver($previous);
            }
        }
    }
}
