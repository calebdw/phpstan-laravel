<?php

declare(strict_types=1);

namespace Tests\Unit;

use Illuminate\Database\ConnectionResolver;
use Illuminate\Database\ConnectionResolverInterface;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\Pivot;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\SQLiteConnection;
use PDO;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

use function in_array;
use function is_array;
use function method_exists;

final class BelongsToManyCreationTest extends TestCase
{
    private ConnectionResolverInterface|null $previous;

    private SQLiteConnection $connection;

    private Model $parent;

    private Model $related;

    protected function setUp(): void
    {
        if (! in_array('sqlite', PDO::getAvailableDrivers(), true)) {
            self::markTestSkipped('The SQLite PDO driver is required.');
        }

        $this->previous   = Model::getConnectionResolver();
        $this->connection = new SQLiteConnection(new PDO('sqlite::memory:'));
        $this->connection->statement('CREATE TABLE related_models (id INTEGER PRIMARY KEY AUTOINCREMENT, name TEXT UNIQUE, counter INTEGER DEFAULT 0, deleted_at DATETIME)');
        $this->connection->statement('CREATE TABLE related_pivot (parent_id INTEGER, related_id INTEGER, UNIQUE(parent_id, related_id))');
        $resolver = new ConnectionResolver(['pivot-test' => $this->connection]);
        $resolver->setDefaultConnection('pivot-test');
        Model::setConnectionResolver($resolver);

        $this->parent = new class extends Model {
        };
        $this->parent->setRawAttributes(['id' => 1], true);
        $this->parent->exists = true;
        $this->related        = new class extends Model {
            use SoftDeletes;

            public function __construct()
            {
                $this->timestamps = false;
                $this->guard([]);

                parent::__construct();
            }
        };
        $this->related->setTable('related_models');
    }

    protected function tearDown(): void
    {
        if (! isset($this->connection)) {
            return;
        }

        if ($this->previous === null) {
            Model::unsetConnectionResolver();
        } else {
            Model::setConnectionResolver($this->previous);
        }
    }

    /** @return iterable<array{string}> */
    public static function creationMethods(): iterable
    {
        foreach (['create', 'createQuietly', 'forceCreate', 'forceCreateQuietly', 'createMany', 'createManyQuietly', 'save', 'saveQuietly', 'firstOrNew'] as $method) {
            yield [$method];
        }
    }

    #[DataProvider('creationMethods')]
    public function testCreationDoesNotHydrateThePivot(string $method): void
    {
        if (! method_exists(BelongsToMany::class, $method)) {
            self::markTestSkipped('The installed Laravel version does not declare this method.');
        }

        $attributes = ['name' => $method];
        $argument   = match ($method) {
            'createMany', 'createManyQuietly' => [$attributes],
            'save', 'saveQuietly' => $this->related->newInstance($attributes),
            default => $attributes,
        };
        $result = $this->relation()->{$method}($argument);

        foreach (is_array($result) ? $result : [$result] as $model) {
            self::assertInstanceOf(Model::class, $model);
            self::assertFalse($model->relationLoaded('assignment'));
            self::assertFalse($model->relationLoaded('pivot'));

            if ($method === 'firstOrNew') {
                self::assertFalse($model->exists);

                continue;
            }

            self::assertSame(1, $this->connection->table('related_pivot')->where('related_id', $model->getKey())->count());
            $loaded = $this->relation()->findOrFail($model->getKey());

            self::assertTrue($loaded->relationLoaded('assignment'));
            self::assertInstanceOf(Pivot::class, $loaded->getRelation('assignment'));
        }
    }

    /** @return iterable<array{string}> */
    public static function conditionalMethods(): iterable
    {
        foreach (['firstOrCreate', 'createOrFirst', 'updateOrCreate', 'incrementOrCreate', 'restoreOrCreate', 'createOrRestore'] as $method) {
            yield [$method];
        }
    }

    #[DataProvider('conditionalMethods')]
    public function testConditionalCreationOnlyHydratesOnTheReadPath(string $method): void
    {
        if (! method_exists(BelongsToMany::class, $method)) {
            self::markTestSkipped('The installed Laravel version does not declare this method.');
        }

        $arguments = [['name' => $method]];

        if ($method === 'incrementOrCreate') {
            $arguments[] = 'counter';
        }

        $created = $this->relation()->{$method}(...$arguments);
        self::assertFalse($created->relationLoaded('assignment'));

        $existing = $this->relation()->{$method}(...$arguments);
        self::assertTrue($existing->relationLoaded('assignment'));
        self::assertSame($created->getKey(), $existing->getKey());
    }

    public function testFindOrNewAndFirstOrNewDoNotGuaranteeAPivot(): void
    {
        $created = $this->relation()->create(['name' => 'existing']);

        self::assertTrue($this->relation()->findOrNew($created->getKey())->relationLoaded('assignment'));
        self::assertFalse($this->relation()->findOrNew(999)->relationLoaded('assignment'));
        self::assertFalse($this->relation()->firstOrNew(['name' => 'existing'])->relationLoaded('assignment'));
    }

    /** @return BelongsToMany<Model, Model> */
    private function relation(): BelongsToMany
    {
        return (new BelongsToMany(
            $this->related->newQuery(),
            $this->parent,
            'related_pivot',
            'parent_id',
            'related_id',
            'id',
            'id',
            'relatedModels',
        ))->using(Pivot::class)->as('assignment');
    }
}
