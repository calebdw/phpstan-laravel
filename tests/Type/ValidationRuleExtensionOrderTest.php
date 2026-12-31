<?php

declare(strict_types=1);

namespace Type;

/** The order in which packages register their extensions does not change a type. */
class ValidationRuleExtensionOrderTest extends ValidationRuleExtensionTest
{
    /** @return string[] */
    public static function getAdditionalConfigFiles(): array
    {
        return [__DIR__ . '/data/config-validation-rule-extension-order.neon'];
    }
}
