<?php

declare(strict_types=1);

namespace CalebDW\PhpstanLaravel\Schema\Sql;

use iamcal\SQLParser;
use Throwable;

use function array_slice;
use function preg_match;
use function str_starts_with;
use function strtoupper;

final class SchemaColumnParser extends SQLParser
{
    /**
     * @param list<string> $tokens
     *
     * @return array<string, mixed>
     */
    public function parse_field($tokens): array
    {
        try {
            $field = parent::parse_field($tokens);
        } catch (Throwable $exception) {
            if (! str_starts_with($exception->getMessage(), 'Unsupported field type:') || preg_match('/^[a-z_][a-z0-9_.]*$/i', $tokens[1] ?? '') !== 1) {
                throw $exception;
            }

            $field = [
                'name' => $this->decode_identifier($tokens[0]),
                'type' => strtoupper($tokens[1]),
                'more' => array_slice($tokens, 2),
            ];
        }

        $field['null'] = ColumnConstraintParser::isNullable(array_slice($tokens, 2));

        return $field;
    }
}
