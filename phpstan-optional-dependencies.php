<?php

declare(strict_types=1);

use iamcal\SQLParser;

return [
    'parameters' => [
        'excludePaths' => [
            'analyse' => class_exists(SQLParser::class) ? [] : [
                __DIR__ . '/src/Schema/Sql/IamcalSqlParser.php',
                __DIR__ . '/src/Schema/Sql/SchemaColumnParser.php',
            ],
        ],
    ],
];
