<?php

declare(strict_types=1);

namespace RequestValidateUnknownRule;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;

use function PHPStan\Testing\assertType;

final class Limits
{
    public const MAX = 'max:5';
}

final class CustomRule implements ValidationRule
{
    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
    }
}

function test(Request $request, int $max, bool $flag): void
{
    $rule = static function (string $attribute, mixed $value, Closure $fail): void {
    };

    $data = $request->validate([
        'only_object' => new CustomRule(),
        'required_object' => ['required', new CustomRule()],
        'typed_object' => ['required', 'integer', new CustomRule()],
        'string_object' => ['required', 'string', new CustomRule()],
        'nullable_object' => ['nullable', new CustomRule()],
        'laravel_rule' => ['required', Rule::exists('users', 'id')],
        'conditional_rule' => ['required', Rule::when($flag, ['min:1'])],
        'concatenated_rule' => ['required', 'max:' . $max],
        'constant_rule' => ['required', Limits::MAX],
        'required_only' => 'required',
        'nullable_only' => 'nullable',
        'inline_closure' => ['required', static function (string $attribute, mixed $value, Closure $fail): void {
        }],
        'variable_closure' => ['required', $rule],
        'typed_closure' => ['required', 'string', $rule],
    ]);

    assertType('mixed', $data['only_object']);
    assertType('mixed', $data['required_object']);
    assertType('int|numeric-string', $data['typed_object']);
    assertType('string', $data['string_object']);
    assertType('mixed', $data['nullable_object']);
    assertType('mixed', $data['laravel_rule']);
    assertType('mixed', $data['conditional_rule']);
    assertType('mixed', $data['concatenated_rule']);
    assertType('mixed', $data['constant_rule']);
    assertType('mixed', $data['required_only']);
    assertType('mixed', $data['nullable_only']);
    assertType('mixed', $data['inline_closure']);
    assertType('mixed', $data['variable_closure']);
    assertType('string', $data['typed_closure']);
    assertType('mixed', $request->required_object);
    assertType('mixed', $request->required_only);
    assertType('string', $request->string_object);
}

class CustomRuleRequest extends FormRequest
{
    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'object' => ['required', new CustomRule()],
            'string' => ['required', 'string', new CustomRule()],
            'array' => ['required', 'array', new CustomRule()],
            'required' => 'required',
            'nullable' => 'nullable',
            'exists' => ['required', Rule::exists('users', 'id')],
            'inline_closure' => ['required', static function (string $attribute, mixed $value, Closure $fail): void {
            }],
        ];
    }
}

function formRequest(CustomRuleRequest $request): void
{
    assertType('array{object: mixed, string: string, array: array<int|string, mixed>, required: mixed, nullable?: mixed, exists: mixed, inline_closure: mixed}', $request->validated());
    assertType('mixed', $request->object);
    assertType('mixed', $request->required);
    assertType('mixed', $request->nullable);
    assertType('string', $request->string);
    assertType('array<int|string, mixed>', $request->array);
}

function validator(): void
{
    $validator = Validator::make([], [
        'object' => ['required', new CustomRule()],
        'required' => 'required',
        'string' => 'required|string',
    ]);

    assertType('array{object: mixed, required: mixed, string: string}', $validator->validated());
}

function stringRules(Request $request): void
{
    $data = $request->validate([
        'string' => 'required|string',
        'ascii' => 'required|ascii',
        'alpha' => 'required|alpha:ascii',
        'lowercase' => 'required|lowercase',
        'uppercase' => 'required|uppercase',
        'hex_color' => 'required|hex_color',
        'timezone' => 'required|timezone',
        'url' => 'required|url:https',
        'uuid' => 'required|uuid',
        'ulid' => 'required|ulid',
    ]);

    assertType('array{string: string, ascii: string, alpha: string, lowercase: string, uppercase: string, hex_color: string, timezone: string, url: string, uuid: string, ulid: string}', $data);
}
