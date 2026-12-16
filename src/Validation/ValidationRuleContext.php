<?php

declare(strict_types=1);

namespace CalebDW\PhpstanLaravel\Validation;

use PhpParser\Node\Expr\CallLike;
use PHPStan\Analyser\Scope;
use PHPStan\Reflection\ClassReflection;
use PHPStan\Reflection\MethodReflection;
use PHPStan\Type\Type;

/**
 * Where a rule was found. The parser creates it and an extension only reads it,
 * so the constructor is not part of the public API.
 *
 * @api
 */
final readonly class ValidationRuleContext
{
    /**
     * @param Scope|null            $scope          The scope of an inline call such as `$request->validate()`. Null for the
     *                                              rules() method of a form request, which is parsed and not analysed.
     * @param ClassReflection|null  $declaringClass The class that declares rules(), which `self` in the rule refers to.
     *                                              Null for an inline call.
     * @param MethodReflection|null $rulesMethod    That rules() method. Null for an inline call.
     * @param Type|null             $ruleType       The type of the rule expression. Null when it is not known, such as for
     *                                              a local variable of rules().
     * @param CallLike|null         $validationCall The inline call that contains the rule. Null for the rules() method of a
     *                                              form request.
     */
    public function __construct(
        public Scope|null $scope,
        public ClassReflection|null $declaringClass,
        public MethodReflection|null $rulesMethod,
        public Type|null $ruleType,
        public CallLike|null $validationCall,
    ) {
    }
}
