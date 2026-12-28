<?php

declare(strict_types=1);

namespace Tests\Unit;

use Illuminate\Database\ConnectionResolver;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\SQLiteConnection;
use PDO;
use PHPUnit\Framework\TestCase;

use function in_array;

final class QualifiedColumnTest extends TestCase
{
    public function testQualifiedValuesUseDifferentTransformationPaths(): void
    {
        if (! in_array('sqlite', PDO::getAvailableDrivers(), true)) {
            self::markTestSkipped('The SQLite PDO driver is required.');
        }

        $connection = new SQLiteConnection(new PDO('sqlite::memory:'));
        $connection->statement('CREATE TABLE qualified_users (id INTEGER, code TEXT)');
        $connection->statement('CREATE TABLE qualified_accounts (user_id INTEGER, code TEXT NOT NULL)');
        $connection->table('qualified_users')->insert([
            ['id' => 1, 'code' => '009'],
            ['id' => 2, 'code' => '010'],
        ]);
        $connection->table('qualified_accounts')->insert(['user_id' => 1, 'code' => '007']);
        $previous = Model::getConnectionResolver();
        $resolver = new ConnectionResolver(['qualified-test' => $connection]);
        $resolver->setDefaultConnection('qualified-test');
        Model::setConnectionResolver($resolver);

        try {
            $model = new class extends Model {
                /** @return array<string, string> */
                protected function casts(): array
                {
                    return ['code' => 'int'];
                }
            };
            $model->setTable('qualified_users');
            $own = $model->newQuery()->where('id', 1);

            self::assertSame('qualified_users.code', $own->qualifyColumn('code'));
            self::assertSame(['qualified_users.id', 'qualified_users.code'], $model->qualifyColumns(['id', 'code']));
            self::assertSame(['qualified_users.id', 'qualified_users.code'], $own->qualifyColumns(['id', 'code']));
            self::assertSame(
                [3 => 'qualified_users.code', 'named' => 'qualified_accounts.code'],
                $own->qualifyColumns([3 => 'code', 'named' => 'qualified_accounts.code']),
            );
            self::assertSame([], $own->qualifyColumns([]));
            self::assertSame([9], $own->pluck('qualified_users.code')->all());
            self::assertSame(9, $own->value('qualified_users.code'));

            $joined = $model->newQuery()->join('qualified_accounts', 'qualified_accounts.user_id', '=', 'qualified_users.id');

            self::assertSame(['007'], $joined->pluck('qualified_accounts.code')->all());
            self::assertSame(7, $joined->value('qualified_accounts.code'));
            self::assertSame(7, $joined->soleValue('qualified_accounts.code'));
            self::assertSame(7, $joined->valueOrFail('qualified_accounts.code'));

            $outer = $model->newQuery()
                ->leftJoin('qualified_accounts', 'qualified_accounts.user_id', '=', 'qualified_users.id')
                ->orderBy('qualified_users.id');

            self::assertSame(['007', null], $outer->pluck('qualified_accounts.code')->all());
        } finally {
            if ($previous === null) {
                Model::unsetConnectionResolver();
            } else {
                Model::setConnectionResolver($previous);
            }
        }
    }

    public function testPluralQualificationUsesSingularOverride(): void
    {
        $model = new class extends Model {
            public function qualifyColumn(mixed $column): string
            {
                return 'custom.' . $column;
            }
        };

        self::assertSame(['key' => 'custom.name'], $model->qualifyColumns(['key' => 'name']));
    }
}
