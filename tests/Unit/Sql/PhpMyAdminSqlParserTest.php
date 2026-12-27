<?php

declare(strict_types=1);

namespace Tests\Unit\Sql;

use CalebDW\PhpstanLaravel\Schema\Sql\PhpMyAdminSqlParser;
use CalebDW\PhpstanLaravel\Schema\Sql\SqlParserManager;
use PHPUnit\Framework\TestCase;
use Tests\Unit\Concerns\SkipsMissingSqlParsers;

final class PhpMyAdminSqlParserTest extends TestCase
{
    use SkipsMissingSqlParsers;

    public function testEnumAndSetLabelsAreDecoded(): void
    {
        $this->skipUnlessParserInstalled(SqlParserManager::DRIVER_PHPMYADMIN);

        $sql = <<<'SQL'
            CREATE TABLE `choices` (
                `status` enum('active','don''t know','a,b','it\'s','','"quoted"') NOT NULL,
                `flags` set('first','it\'s','don''t know') NOT NULL,
                `name` varchar(255)
            );
            SQL;

        $tables = (new PhpMyAdminSqlParser())->parseTables($sql);
        self::assertCount(1, $tables);
        $columns = $tables[0]->columns;

        self::assertSame(['active', "don't know", 'a,b', "it's", '', '"quoted"'], $columns[0]->values);
        self::assertSame(['first', "it's", "don't know"], $columns[1]->values);
        self::assertSame([], $columns[2]->values);
    }
}
