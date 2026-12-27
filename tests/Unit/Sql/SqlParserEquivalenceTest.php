<?php

declare(strict_types=1);

namespace Tests\Unit\Sql;

use CalebDW\PhpstanLaravel\Schema\Sql\IamcalSqlParser;
use CalebDW\PhpstanLaravel\Schema\Sql\PhpMyAdminSqlParser;
use CalebDW\PhpstanLaravel\Schema\Sql\SqlParser;
use CalebDW\PhpstanLaravel\Schema\Sql\SqlParserManager;
use CalebDW\PhpstanLaravel\Schema\Sql\TableDefinition;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;
use Tests\Unit\Concerns\SkipsMissingSqlParsers;

use function array_map;
use function file_get_contents;
use function usort;

/**
 * Both parsers are optional and interchangeable, so they have to agree on what
 * a schema dump means. Anything they disagree about is a bug in one of them.
 */
class SqlParserEquivalenceTest extends TestCase
{
    use SkipsMissingSqlParsers;

    /** @return iterable<string, array{string}> */
    public static function schemaProvider(): iterable
    {
        yield 'basic schema' => [__DIR__ . '/../data/schema/basic_schema/default-schema.dump'];
        yield 'duplicate create statements' => [__DIR__ . '/../data/schema/schema_with_create_statements_for_same_table/mysql-schema.dump'];
        yield 'nonstandard name' => [__DIR__ . '/../data/schema/schema_with_nonstandard_name/pgsql.sql'];
    }

    #[Test]
    #[DataProvider('schemaProvider')]
    public function both_parsers_describe_the_same_schema(string $path): void
    {
        $this->skipUnlessParserInstalled(SqlParserManager::DRIVER_IAMCAL, SqlParserManager::DRIVER_PHPMYADMIN);

        $sql = file_get_contents($path);
        self::assertNotFalse($sql);

        $this->assertSame(
            $this->normalize(new PhpMyAdminSqlParser(), $sql),
            $this->normalize(new IamcalSqlParser(), $sql),
        );
    }

    /**
     * Dumps written by hand state NULL and NOT NULL less consistently than
     * mysqldump does, which is where the two parsers are most likely to drift
     * apart on nullability.
     */
    #[Test]
    public function both_parsers_agree_on_columns_without_a_null_constraint(): void
    {
        $this->skipUnlessParserInstalled(SqlParserManager::DRIVER_IAMCAL, SqlParserManager::DRIVER_PHPMYADMIN);

        $sql = <<<'SQL'
            CREATE TABLE `t` (
                `id` int NOT NULL AUTO_INCREMENT,
                `action_value` float DEFAULT 0,
                `fba_vat` float DEFAULT NULL,
                `not_null_col` int NOT NULL DEFAULT 1,
                `bare_varchar` varchar(255),
                `body` text,
                PRIMARY KEY (`id`)
            );
            SQL;

        $this->assertSame(
            $this->normalize(new PhpMyAdminSqlParser(), $sql),
            $this->normalize(new IamcalSqlParser(), $sql),
        );
    }

    /** @return iterable<string, array{string, string, bool}> */
    public static function trailingConstraintProvider(): iterable
    {
        $columns = [
            'scalar default' => ['numeric DEFAULT 1 NOT NULL', false],
            'expression default' => ['numeric DEFAULT (0 + 1) NOT NULL', false],
            'nested default' => ['numeric DEFAULT ((0 + 1)) NOT NULL', false],
            'nullable default' => ['numeric DEFAULT (0 + 1)', true],
            'quoted constraint' => ["text DEFAULT 'NOT NULL'", true],
            'quoted parentheses' => ["text DEFAULT '(NOT NULL)'", true],
            'opening parenthesis literal' => ["text DEFAULT '(' NOT NULL", false],
            'closing parenthesis literal' => ["text DEFAULT ')' NOT NULL", false],
            'escaped quote' => ["text DEFAULT 'it''s NOT NULL'", true],
            'nested predicate' => ['integer DEFAULT (CASE WHEN 1 IS NOT NULL THEN 1 ELSE 0 END)', true],
            'constraint after predicate' => ['integer DEFAULT (CASE WHEN 1 IS NOT NULL THEN 1 ELSE 0 END) NOT NULL', false],
            'check predicate' => ['integer CHECK (id IS NOT NULL)', true],
            'constraint after check' => ['integer CHECK (id IS NOT NULL) NOT NULL', false],
            'commented constraint' => ['integer DEFAULT 1 /* NOT NULL */', true],
            'split constraint' => ['integer DEFAULT 1 NOT /* comment */ NULL', false],
        ];

        foreach ([SqlParserManager::DRIVER_IAMCAL, SqlParserManager::DRIVER_PHPMYADMIN, SqlParserManager::DRIVER_POSTGRES] as $driver) {
            foreach ($columns as $name => [$column, $nullable]) {
                yield $driver . ': ' . $name => [$driver, $column, $nullable];
            }
        }
    }

    #[Test]
    #[DataProvider('trailingConstraintProvider')]
    public function parsers_read_top_level_nullability_constraints(string $driver, string $column, bool $nullable): void
    {
        $this->skipUnlessParserInstalled($driver);

        $tables = (new SqlParserManager($driver))->driver()->parseTables(
            'CREATE TABLE constraints_test (id integer NOT NULL, value ' . $column . ');',
        );

        self::assertCount(1, $tables);
        self::assertCount(2, $tables[0]->columns);
        self::assertSame($nullable, $tables[0]->columns[1]->nullable);
    }

    /** @return list<array{name: string, columns: list<array{name: string, type: string, nullable: bool}>}> */
    private function normalize(SqlParser $parser, string $sql): array
    {
        $tables = array_map(
            static fn (TableDefinition $table): array => [
                'name' => $table->name,
                'columns' => array_map(
                    static fn ($column): array => [
                        'name' => $column->name,
                        'type' => $column->type,
                        'nullable' => $column->nullable,
                    ],
                    $table->columns,
                ),
            ],
            $parser->parseTables($sql),
        );

        usort($tables, static fn (array $a, array $b): int => $a['name'] <=> $b['name']);

        return $tables;
    }
}
