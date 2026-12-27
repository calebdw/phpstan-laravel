<?php

declare(strict_types=1);

namespace CalebDW\PhpstanLaravel\Schema\Sql;

use PhpMyAdmin\SqlParser\Components\CreateDefinition;
use PhpMyAdmin\SqlParser\Components\OptionsArray;
use PhpMyAdmin\SqlParser\Exceptions\LexerException;
use PhpMyAdmin\SqlParser\Exceptions\ParserException;
use PhpMyAdmin\SqlParser\Lexer;
use PhpMyAdmin\SqlParser\Parser;
use PhpMyAdmin\SqlParser\Statements\CreateStatement;
use PhpMyAdmin\SqlParser\Token;

use function array_values;
use function in_array;
use function is_array;
use function is_string;
use function strtolower;

final class PhpMyAdminSqlParser implements SqlParser
{
    public function __construct(private readonly SqlParser|null $fallback = null)
    {
    }

    /** @inheritDoc */
    public function parseTables(string $sql): array
    {
        try {
            // LexerException and ParserException are unrelated - both extend
            // Exception directly - so a dump that fails to tokenise at all, such
            // as one using a character the MySQL lexer does not know, escapes a
            // catch of ParserException alone.
            $parser = new Parser($sql, true);
        } catch (LexerException | ParserException $exception) {
            if ($this->fallback !== null) {
                return $this->fallback->parseTables($sql);
            }

            throw SqlParserFailure::create('Failed to parse SQL schema with phpmyadmin/sql-parser.', $exception);
        }

        $tables = [];

        foreach ($parser->statements as $statement) {
            if (! $statement instanceof CreateStatement || $statement->name?->table === null) {
                continue;
            }

            if (! is_array($statement->fields)) {
                continue;
            }

            $columns = [];

            foreach ($statement->fields as $field) {
                if ($field->name === null || $field->type === null) {
                    continue;
                }

                $columns[] = new ColumnDefinition(
                    $field->name,
                    $field->type->name,
                    $this->convertTypeOptions($field->type->options),
                    $this->isNullable($field),
                    $this->resolveValues($field),
                );
            }

            // Keyed by name so that a table created more than once collapses to
            // its last definition, as required by SqlParser::parseTables().
            $tables[$statement->name->table] = new TableDefinition($statement->name->table, $columns);
        }

        return array_values($tables);
    }

    private function isNullable(CreateDefinition $definition): bool
    {
        if ($definition->options?->has('NOT NULL')) {
            return false;
        }

        $default = $definition->options?->has('DEFAULT');

        return ! is_string($default) || ColumnConstraintParser::isNullable($this->constraintTokens($default));
    }

    /** @return iterable<string> */
    private function constraintTokens(string $expression): iterable
    {
        foreach ((new Lexer($expression, true))->list->tokens as $token) {
            if ($token->type === Token::TYPE_WHITESPACE || $token->type === Token::TYPE_COMMENT) {
                continue;
            }

            $value = $token->keyword ?? $token->token;

            if (! is_string($value)) {
                continue;
            }

            yield $value;
        }
    }

    /** @return list<string> */
    private function resolveValues(CreateDefinition $definition): array
    {
        if (! in_array($definition->type?->name, ['ENUM', 'SET'], true)) {
            return [];
        }

        $values = $definition->type->parameters;

        $result = [];

        foreach ($values as $value) {
            $decoded = (new Token((string) $value, Token::TYPE_STRING))->value;

            if (! is_string($decoded)) {
                continue;
            }

            $result[] = $decoded;
        }

        return $result;
    }

    /** @return list<lowercase-string> */
    private function convertTypeOptions(OptionsArray $options): array
    {
        $result = [];

        foreach ($options->options as $option) {
            if (is_array($option)) {
                $result[] = strtolower($option['name']);
            } else {
                $result[] = strtolower($option);
            }
        }

        return $result;
    }
}
