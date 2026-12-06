<?php

declare(strict_types=1);

namespace RequestValidateUnknownRule;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

use function PHPStan\Testing\assertType;

/** A rule object the helper cannot read: it says nothing about the value type or presence. */
final class OpaqueRule implements ValidationRule
{
    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
    }
}

function test(Request $request): void
{
    $data = $request->validate([
        'only_object' => new OpaqueRule(),
        'required_object' => ['required', new OpaqueRule()],
        'typed_object' => ['required', 'integer', new OpaqueRule()],
        'string_object' => ['required', 'string', new OpaqueRule()],
        'nullable_object' => ['nullable', new OpaqueRule()],
        'laravel_rule' => ['required', Rule::exists('users', 'id')],
    ]);

    // The opaque rule can accept any value, so the value type is unknown.
    assertType('mixed', $data['only_object']);
    assertType('mixed', $data['required_object']);
    // A readable type rule still constrains the value.
    assertType('int|numeric-string', $data['typed_object']);
    assertType('string', $data['string_object']);
    assertType('mixed', $data['nullable_object']);
    // Laravel's own rule objects keep the default.
    assertType('string', $data['laravel_rule']);
}
