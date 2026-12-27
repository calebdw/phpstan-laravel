<?php

declare(strict_types=1);

namespace Tests\Unit;

use Illuminate\Database\ConnectionResolver;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\SQLiteConnection;
use PDO;
use PHPUnit\Framework\TestCase;

use function in_array;

final class ModelPluckTest extends TestCase
{
    public function testValuesUseModelCastsButKeysUseRawColumns(): void
    {
        if (! in_array('sqlite', PDO::getAvailableDrivers(), true)) {
            self::markTestSkipped('The SQLite PDO driver is required.');
        }

        $connection = new SQLiteConnection(new PDO('sqlite::memory:'));
        $connection->statement('CREATE TABLE pluck_values (id INTEGER, code TEXT, name TEXT)');
        $connection->table('pluck_values')->insert([
            ['id' => 1, 'code' => '001', 'name' => 'alpha'],
            ['id' => 2, 'code' => '2', 'name' => 'beta'],
        ]);
        $previous = Model::getConnectionResolver();
        $resolver = new ConnectionResolver(['pluck-test' => $connection]);
        $resolver->setDefaultConnection('pluck-test');
        Model::setConnectionResolver($resolver);

        try {
            $model = new class extends Model {
                public function getNameAttribute(string $value): string
                {
                    return 'accessed-' . $value;
                }
            };
            $model->setTable('pluck_values');
            $model->mergeCasts(['id' => 'string', 'code' => 'integer']);

            self::assertSame(['1', '2'], $model->newQuery()->orderBy('id')->pluck('id')->all());
            self::assertSame([1, 2], $model->newQuery()->orderBy('id')->pluck('code')->all());
            self::assertSame([1 => 'accessed-alpha', 2 => 'accessed-beta'], $model->newQuery()->orderBy('id')->pluck('name', 'id')->all());
            self::assertSame(['001' => 'accessed-alpha', 2 => 'accessed-beta'], $model->newQuery()->orderBy('id')->pluck('name', 'code')->all());
            self::assertSame(['001' => '1', 2 => '2'], $model->newQuery()->orderBy('id')->pluck('id', 'code')->all());
        } finally {
            if ($previous === null) {
                Model::unsetConnectionResolver();
            } else {
                Model::setConnectionResolver($previous);
            }
        }
    }
}
