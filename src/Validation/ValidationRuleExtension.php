<?php

declare(strict_types=1);

namespace CalebDW\PhpstanLaravel\Validation;

use PhpParser\Node\Expr;
use PHPStan\DependencyInjection\ExtensionInterface;

/**
 * Reads the rules of another package, which the rules() parser cannot read by
 * itself.
 *
 * Register an implementation with the `laravel.validationRuleExtension` tag:
 *
 * ```
 * services:
 *   - class: Acme\AcmeRuleExtension
 *     tags: [laravel.validationRuleExtension]
 * ```
 *
 * Every extension is asked about every rule, except a literal string and an
 * inline closure. The parser does not read a rule that an extension handles.
 *
 * When several extensions handle the same rule, their results are
 * alternatives: the types are joined, the key is guaranteed only when every
 * result guarantees it, and any other flag counts when one result sets it.
 * Separate rules of one field narrow each other. When no value fits them all,
 * the field gets a type that covers each of them.
 *
 * @api
 */
#[ExtensionInterface(self::TAG)]
interface ValidationRuleExtension
{
    public const string TAG = 'laravel.validationRuleExtension';

    /**
     * @param Expr $rule One entry of a field's rules, with every chained call. It can be any expression, such as
     *                   `Rule::in()`, or a variable or the operand of a spread that holds several rules. Each branch of
     *                   a ternary is an entry of its own. Class names are fully qualified, except self, static and parent.
     *
     * @return ValidationRuleResult|null Null when the extension does not handle the rule.
     */
    public function getTypeFromRule(Expr $rule, ValidationRuleContext $context): ValidationRuleResult|null;
}
