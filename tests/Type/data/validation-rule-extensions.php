<?php

declare(strict_types=1);

namespace ValidationRuleExtension;

use CalebDW\PhpstanLaravel\Validation\ValidationRuleDescription;
use CalebDW\PhpstanLaravel\Validation\ValidationRuleExtension;
use PhpParser\Node\Expr;
use PhpParser\Node\Expr\MethodCall;
use PhpParser\Node\Expr\New_;
use PhpParser\Node\Expr\StaticCall;
use PhpParser\Node\Identifier;
use PhpParser\Node\Name;
use PHPStan\Analyser\Scope;
use PHPStan\Type\Accessory\AccessoryArrayListType;
use PHPStan\Type\Accessory\AccessoryNonEmptyStringType;
use PHPStan\Type\ArrayType;
use PHPStan\Type\IntegerType;
use PHPStan\Type\MixedType;
use PHPStan\Type\StringType;
use PHPStan\Type\TypeCombinator;

use function array_intersect;
use function in_array;

final class FieldRuleExtension implements ValidationRuleExtension
{
    public function describe(Expr $rule, Scope|null $scope): ValidationRuleDescription|null
    {
        $calls = [];

        while ($rule instanceof MethodCall && $rule->name instanceof Identifier) {
            $calls[] = $rule->name->toString();
            $rule    = $rule->var;
        }

        if (! $rule instanceof StaticCall || ! $rule->class instanceof Name || ! $rule->name instanceof Identifier) {
            return null;
        }

        if ($rule->class->toString() !== Field::class) {
            return null;
        }

        $type = match ($rule->name->toString()) {
            'string' => new StringType(),
            'list' => TypeCombinator::intersect(new ArrayType(new IntegerType(), new MixedType()), new AccessoryArrayListType()),
            'oneOf' => $scope?->getType($rule->getArgs()[0]->value)->getIterableValueType() ?? new MixedType(),
            default => new MixedType(),
        };

        if (in_array('nullable', $calls, true)) {
            $type = TypeCombinator::addNull($type);
        }

        return new ValidationRuleDescription(
            $type,
            guaranteesPresence: in_array('required', $calls, true),
            mayOmitKey: array_intersect(['sometimes', 'excludeIf'], $calls) !== [],
        );
    }
}

/** Reads `new Token()`, and a chain that ends in `token()`, so that two extensions can describe one rule. */
final class TokenRuleExtension implements ValidationRuleExtension
{
    public function describe(Expr $rule, Scope|null $scope): ValidationRuleDescription|null
    {
        $isToken = $rule instanceof New_ && $rule->class instanceof Name && $rule->class->toString() === Token::class;
        $isCall  = $rule instanceof MethodCall && $rule->name instanceof Identifier && $rule->name->toString() === 'token';

        if (! $isToken && ! $isCall) {
            return null;
        }

        return new ValidationRuleDescription(
            TypeCombinator::intersect(new StringType(), new AccessoryNonEmptyStringType()),
        );
    }
}
