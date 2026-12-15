<?php

declare(strict_types=1);

namespace CalebDW\PhpstanLaravel\Validation;

use PhpParser\Node\Expr;
use PHPStan\Analyser\Scope;
use PHPStan\DependencyInjection\ExtensionInterface;

/**
 * Describes the rules of another package, which the rules() parser cannot
 * read by itself.
 *
 * Register an implementation with the `laravel.validationRuleExtension` tag:
 *
 * ```
 * services:
 *   - class: Acme\AcmeRuleExtension
 *     tags: [laravel.validationRuleExtension]
 * ```
 *
 * Every extension is asked about every rule that is not a literal string or a
 * closure. The types of one field narrow each other, and types that exclude
 * each other are joined.
 */
#[ExtensionInterface(self::TAG)]
interface ValidationRuleExtension
{
    public const string TAG = 'laravel.validationRuleExtension';

    /**
     * @param Expr       $rule  One entry of a field's rules, with every chained call. It can be any expression,
     *                          such as a variable that holds several rules. Class names are fully qualified,
     *                          except self, static and parent.
     * @param Scope|null $scope Null when the rules come from the rules() method of a form request.
     *
     * @return ValidationRuleDescription|null Null when the extension does not know the rule.
     */
    public function describe(Expr $rule, Scope|null $scope): ValidationRuleDescription|null;
}
