<?php

declare(strict_types=1);

namespace ValidationRuleExtension;

use CalebDW\PhpstanLaravel\Validation\ValidationRuleContext;
use CalebDW\PhpstanLaravel\Validation\ValidationRuleExtension;
use CalebDW\PhpstanLaravel\Validation\ValidationRuleResult;
use Closure;
use PhpParser\Node\Expr;
use PhpParser\Node\Expr\MethodCall;
use PhpParser\Node\Expr\StaticCall;
use PhpParser\Node\Identifier;
use PhpParser\Node\Name;
use PHPStan\Type\Accessory\AccessoryArrayListType;
use PHPStan\Type\Accessory\AccessoryNonEmptyStringType;
use PHPStan\Type\ArrayType;
use PHPStan\Type\Constant\ConstantStringType;
use PHPStan\Type\IntegerType;
use PHPStan\Type\MixedType;
use PHPStan\Type\NeverType;
use PHPStan\Type\ObjectType;
use PHPStan\Type\StringType;
use PHPStan\Type\TypeCombinator;
use PHPStan\Type\VerbosityLevel;

use function implode;
use function in_array;

final class FieldRuleExtension implements ValidationRuleExtension
{
    public function getTypeFromRule(Expr $rule, ValidationRuleContext $context): ValidationRuleResult|null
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

        $constructor = $rule->name->toString();

        $type = match ($constructor) {
            'string' => new StringType(),
            'list' => TypeCombinator::intersect(new ArrayType(new IntegerType(), new MixedType()), new AccessoryArrayListType()),
            'oneOf' => $context->scope?->getType($rule->getArgs()[0]->value)->getIterableValueType() ?? new MixedType(),
            'except' => TypeCombinator::remove(new MixedType(), $context->scope?->getType($rule->getArgs()[0]->value) ?? new NeverType()),
            default => new MixedType(),
        };

        return new ValidationRuleResult(
            $type,
            nullable: in_array('nullable', $calls, true),
            guaranteesPresence: in_array('required', $calls, true),
            sometimes: in_array('sometimes', $calls, true),
            mayExclude: in_array('excludeIf', $calls, true),
            stripsUnvalidatedKeys: $constructor === 'list',
        );
    }
}

/** Reads a chain that FieldRuleExtension reads too. */
final class TokenRuleExtension implements ValidationRuleExtension
{
    public function getTypeFromRule(Expr $rule, ValidationRuleContext $context): ValidationRuleResult|null
    {
        $method = $rule instanceof MethodCall && $rule->name instanceof Identifier ? $rule->name->toString() : null;

        if (! in_array($method, ['token', 'requiredToken'], true)) {
            return null;
        }

        return new ValidationRuleResult(
            TypeCombinator::intersect(new StringType(), new AccessoryNonEmptyStringType()),
            guaranteesPresence: $method === 'requiredToken',
        );
    }
}

/** Reads a rule that is known by its type alone, whatever expression builds it. */
final class TypedRuleExtension implements ValidationRuleExtension
{
    public function getTypeFromRule(Expr $rule, ValidationRuleContext $context): ValidationRuleResult|null
    {
        $types = [
            Blank::class => TypeCombinator::addNull(new StringType()),
            HasKeys::class => new ArrayType(new MixedType(), new MixedType()),
            Base64File::class => new StringType(),
            Closure::class => new StringType(),
        ];

        foreach ($types as $class => $type) {
            if ($context->ruleType !== null && (new ObjectType($class))->isSuperTypeOf($context->ruleType)->yes()) {
                return new ValidationRuleResult($type);
            }
        }

        return null;
    }
}

/** Gives the context of the rule as the type of its value. */
final class ProbeRuleExtension implements ValidationRuleExtension
{
    public function getTypeFromRule(Expr $rule, ValidationRuleContext $context): ValidationRuleResult|null
    {
        $isProbe = $context->ruleType !== null
            && (new ObjectType(Probe::class))->isSuperTypeOf($context->ruleType)->yes();

        if (! $isProbe && ! ($rule instanceof Expr\Variable && $rule->name === 'probe')) {
            return null;
        }

        $call   = $context->validationCall;
        $called = $call instanceof Expr\FuncCall || $call instanceof MethodCall || $call instanceof StaticCall ? $call->name : null;

        return new ValidationRuleResult(new ConstantStringType(implode(', ', [
            $context->scope === null ? 'no scope' : 'scope',
            $context->declaringClass?->getNativeReflection()->getShortName() ?? 'no class',
            $context->rulesMethod === null ? 'no method' : $context->rulesMethod->getDeclaringClass()->getNativeReflection()->getShortName() . '::' . $context->rulesMethod->getName(),
            $context->ruleType?->getTemplateType(Probe::class, 'T')->describe(VerbosityLevel::precise()) ?? 'no type',
            $called instanceof Name || $called instanceof Identifier ? $called->toString() : 'no call',
        ])));
    }
}
