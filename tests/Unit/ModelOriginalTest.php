<?php

declare(strict_types=1);

namespace Tests\Unit;

use Illuminate\Database\ConnectionResolver;
use Illuminate\Database\Eloquent\Casts\AsStringable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\SQLiteConnection;
use PDO;
use PHPUnit\Framework\TestCase;

use function in_array;

final class ModelOriginalTest extends TestCase
{
    public function testOriginalTransformsDefaults(): void
    {
        $model = new class extends Model {
            public function getComputedAttribute(mixed $value): int
            {
                return 5;
            }

            /** @return array<string, string> */
            protected function casts(): array
            {
                return ['meta' => 'array', 'code' => 'int'];
            }
        };

        self::assertSame(123, $model->getOriginal('meta', '123'));
        self::assertFalse($model->getOriginal('meta', 'false'));
        self::assertNull($model->getOriginal('meta', 'null'));
        self::assertNull($model->getOriginal('meta', null));
        self::assertSame(5, $model->getOriginal('computed', null));
        self::assertSame(-1, $model->getOriginal('code', -1));
        self::assertSame('123', $model->getRawOriginal('meta', '123'));
    }

    public function testRawOriginalTracksStorageBeforeAndAfterSave(): void
    {
        if (! in_array('sqlite', PDO::getAvailableDrivers(), true)) {
            self::markTestSkipped('The SQLite PDO driver is required.');
        }

        $connection = new SQLiteConnection(new PDO('sqlite::memory:'));
        $connection->statement('CREATE TABLE original_values (id INTEGER PRIMARY KEY, code TEXT, meta TEXT)');
        $connection->table('original_values')->insert(['id' => 1, 'code' => '001', 'meta' => '[1]']);
        $previous = Model::getConnectionResolver();
        $resolver = new ConnectionResolver(['original-test' => $connection]);
        $resolver->setDefaultConnection('original-test');
        Model::setConnectionResolver($resolver);

        try {
            $prototype = new class extends Model {
                /** @return array<string, string> */
                protected function casts(): array
                {
                    return ['code' => 'int', 'meta' => 'array'];
                }
            };
            $prototype->setTable('original_values');
            $model             = $prototype->newQuery()->findOrFail(1);
            $model->timestamps = false;

            self::assertSame('001', $model->getRawOriginal('code'));
            self::assertSame(1, $model->getOriginal('code'));
            self::assertSame('[1]', $model->getRawOriginal('meta'));
            self::assertSame([1], $model->getOriginal('meta'));

            $model->code = 2;
            $model->meta = [2];

            self::assertSame('001', $model->getRawOriginal('code'));
            $model->save();
            self::assertSame(2, $model->getRawOriginal('code'));
            self::assertSame('[2]', $model->getRawOriginal('meta'));

            $model->refresh();

            self::assertSame('2', $model->getRawOriginal('code'));
            self::assertSame(2, $model->getOriginal('code'));
        } finally {
            if ($previous === null) {
                Model::unsetConnectionResolver();
            } else {
                Model::setConnectionResolver($previous);
            }
        }
    }

    public function testFrameworkClassCastStoresStrings(): void
    {
        $model = new class extends Model {
            /** @return array<string, string> */
            protected function casts(): array
            {
                return ['id' => AsStringable::class];
            }
        };
        $model->setRawAttributes(['id' => 1], true);

        self::assertSame(1, $model->getRawOriginal('id'));

        $model->id = '2';
        $model->syncOriginal();

        self::assertSame('2', $model->getRawOriginal('id'));

        $model->id = null;
        $model->syncOriginal();

        self::assertNull($model->getRawOriginal('id'));
    }
}
