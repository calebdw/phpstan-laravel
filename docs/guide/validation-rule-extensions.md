# Validation rule extensions

The [`rules()` parser](form-requests.md) reads Laravel's own rules. A package
with its own rule objects or rule builders can add an extension that reads
those. The extension answers for one rule at a time, and the parser still
combines the rules of a field and builds the shape.

## Writing an extension

Implement `ValidationRuleExtension`, and return `null` for every rule that the
extension does not handle:

```php
namespace Acme\PHPStan;

use Acme\Rules\Sku;
use CalebDW\PhpstanLaravel\Validation\ValidationRuleContext;
use CalebDW\PhpstanLaravel\Validation\ValidationRuleExtension;
use CalebDW\PhpstanLaravel\Validation\ValidationRuleResult;
use PhpParser\Node\Expr;
use PHPStan\Type\ObjectType;
use PHPStan\Type\StringType;

final class SkuRuleExtension implements ValidationRuleExtension
{
    public function getTypeFromRule(Expr $rule, ValidationRuleContext $context): ValidationRuleResult|null
    {
        if ($context->ruleType === null || ! (new ObjectType(Sku::class))->isSuperTypeOf($context->ruleType)->yes()) {
            return null;
        }

        return new ValidationRuleResult(new StringType());
    }
}
```

Register it with the `laravel.validationRuleExtension` tag, in the
`extension.neon` of your package or in your own PHPStan configuration:

```neon
services:
    - class: Acme\PHPStan\SkuRuleExtension
      tags: [laravel.validationRuleExtension]
```

```php
$request->validate(['sku' => ['required', new Sku()]]);
// before: array{sku: mixed}
// after:  array{sku: string}
```

An extension is asked about every rule except literal strings, such as
`'required|string'`, and inline closures. That includes Laravel's own rule
objects. The parser does not read a rule that an extension handles.

## The context

`$rule` is the expression of one rule, with every chained call. It can also be a
variable, or the operand of a spread, that holds several rules.
`ValidationRuleContext` says where it was found:

| Property | Inline call, such as `$request->validate()` | `rules()` of a form request |
| --- | --- | --- |
| `scope` | the scope of the call | `null` |
| `validationCall` | the call | `null` |
| `declaringClass` | `null` | the class that declares `rules()` |
| `rulesMethod` | `null` | that `rules()` method |
| `ruleType` | the type of `$rule`, or `null` when it is not known | the same |

The `rules()` method of a form request is parsed and not analysed, so there is
no scope and the types of its local variables are not known. `ruleType` is
`null` for a rule that is in such a variable.

## The result

`type` holds the values that the rule accepts. The other arguments of
`ValidationRuleResult` are `false` by default:

| Argument | Set it when |
| --- | --- |
| `nullable` | the rule adds `nullable` to the field |
| `guaranteesPresence` | validation always fails when the key is absent, as with `required` |
| `sometimes` | the rule adds `sometimes` to the field |
| `mayExclude` | the rule can leave out the key and its child keys, as with `exclude_if` |
| `stripsUnvalidatedKeys` | the rule adds a plain `array` or `list` to the field, so `validated()` by default returns only the child keys that have rules, when there are any |

- `sometimes` and `mayExclude` win over `guaranteesPresence`. The rules of child
  keys still run after `sometimes`, but not after an exclusion.
- When you are not sure about a flag, leave `guaranteesPresence` out and set the
  others. The type is then wider, and not wrong.
- A rule that accepts `null` by itself has `null` in its `type`. It is not
  `nullable`, because the other rules of the field still run for `null`.
- An implicit rule also runs for an absent key. That alone does not guarantee
  that the key is present.
- Laravel skips a rule that is not implicit for an empty string. The parser does
  not add that string to the types of Laravel's own rules, so leave it out of
  `type` too.

The parser does not know about rules that your package adds for child keys.
Describe those children in `type`. The parser uses them only when the field has
no other rules for child keys. Laravel leaves out a plain `array` without any of
its children, so such a rule guarantees the key only when it guarantees a child
too.

## Several rules and several extensions

Separate rules of one field narrow each other: `'integer'` next to a rule that
accepts strings gives `numeric-string`. When no value fits them all, the field
gets a type that covers each of them.

When several extensions handle the same rule, each result is a possible
reading of it. The types are joined, the key is guaranteed only when every
result guarantees it, and any other argument counts when one result sets it.
The order of registration does not matter.
