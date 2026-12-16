<?php

declare(strict_types=1);

namespace CalebDW\PhpstanLaravel\Validation;

use PHPStan\Type\Type;

/**
 * What one rule says about its field. The parser combines it with the other
 * rules of that field.
 *
 * When a flag depends on something the extension cannot see, leave
 * $guaranteesPresence false and set the other flags to true. The type is then
 * wider, and not wrong.
 *
 * @api
 */
final readonly class ValidationRuleResult
{
    /**
     * @param Type $type                  The values the rule accepts when Laravel runs it, with null only when the rule
     *                                    itself accepts null. Leave out the empty string that Laravel skips the rule for.
     * @param bool $nullable              Whether the rule adds `nullable` to the field.
     * @param bool $guaranteesPresence    Whether validation always fails when the key is absent. An implicit rule also
     *                                    runs for an absent key, and that alone is no guarantee.
     * @param bool $sometimes             Whether the rule adds `sometimes` to the field. The rules of child keys still run
     *                                    for an absent key. Wins over $guaranteesPresence.
     * @param bool $mayExclude            Whether the rule can leave out the key and its child keys, as `exclude_if` does.
     *                                    Wins over $guaranteesPresence.
     * @param bool $stripsUnvalidatedKeys Whether the rule adds a plain `array` or `list` to the field. When child keys
     *                                    have rules, validated() by default returns only those child keys.
     *
     * @api
     */
    public function __construct(
        public Type $type,
        public bool $nullable = false,
        public bool $guaranteesPresence = false,
        public bool $sometimes = false,
        public bool $mayExclude = false,
        public bool $stripsUnvalidatedKeys = false,
    ) {
    }
}
