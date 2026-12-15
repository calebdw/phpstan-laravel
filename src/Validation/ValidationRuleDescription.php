<?php

declare(strict_types=1);

namespace CalebDW\PhpstanLaravel\Validation;

use PHPStan\Type\Type;

final readonly class ValidationRuleDescription
{
    /**
     * @param Type $type               The values the rule accepts when Laravel runs it. A union with null makes
     *                                 the whole field nullable.
     * @param bool $guaranteesPresence Whether validation always fails when the key is absent. An implicit rule
     *                                 also runs for an absent key, and that alone is no guarantee.
     * @param bool $mayOmitKey         Whether the rule can leave the key out, as `sometimes` and `exclude_if` do.
     *                                 This wins over every rule that guarantees presence.
     */
    public function __construct(
        public Type $type,
        public bool $guaranteesPresence = false,
        public bool $mayOmitKey = false,
    ) {
    }
}
