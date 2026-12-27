<?php

declare(strict_types=1);

namespace CalebDW\PhpstanLaravel\Schema\Sql;

use function max;

final class ColumnConstraintParser
{
    /** @param iterable<string> $tokens */
    public static function isNullable(iterable $tokens): bool
    {
        $depth = 0;
        $not   = false;

        foreach ($tokens as $token) {
            if ($token === '(') {
                $depth++;
                $not = false;
            } elseif ($token === ')') {
                $depth = max(0, $depth - 1);
                $not   = false;
            } elseif ($depth === 0) {
                if ($token === 'NOT NULL' || ($not && $token === 'NULL')) {
                    return false;
                }

                $not = $token === 'NOT';
            }
        }

        return true;
    }
}
