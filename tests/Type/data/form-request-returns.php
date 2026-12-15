<?php

declare(strict_types=1);

namespace FormRequestReturns;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

use function PHPStan\Testing\assertType;

function testEachReturnIsOneShape(
    KeyInLastReturn $keyInLast,
    KeyInFirstReturn $keyInFirst,
    RequiredInLastReturn $requiredInLast,
    RequiredInFirstReturn $requiredInFirst,
    RequiredInEveryReturn $requiredInEvery,
    TypePerReturn $type,
    NullableInFirstReturn $nullable,
    EmptyReturn $empty,
    ParentPerReturn $parent,
): void {
    assertType('array{title?: string, note?: string}', $keyInLast->validated());
    assertType('array{title?: string, note?: string}', $keyInFirst->validated());
    assertType('array{title?: string}', $requiredInLast->validated());
    assertType('array{title?: string}', $requiredInFirst->validated());
    assertType('array{title: string, count?: int|numeric-string}', $requiredInEvery->validated());
    assertType('array{value: array<int|string, mixed>}|array{value: int|numeric-string}', $type->validated());
    assertType('array{value: string|null}', $nullable->validated());
    assertType('array{}|array{title: string}', $empty->validated());
    assertType('array{author?: array<int|string, mixed>}', $parent->validated());
}

function testReadersOfTheShape(KeyInLastReturn $keyInLast, TypePerReturn $type): void
{
    assertType('string|null', $keyInLast->validated('title'));
    assertType('array{title?: string}', $keyInLast->safe(['title']));
    assertType('Illuminate\Support\ValidatedInput<array{title?: string, note?: string}>', $keyInLast->safe());
    assertType('string', $keyInLast->title);
    assertType('array<int|string, mixed>|int|numeric-string', $type->value);
}

function testReturnWithoutAShape(
    UnreadableFirstReturn $first,
    UnreadableLastReturn $last,
    UnreadableItems $items,
    OnlyEmptyReturn $empty,
): void {
    assertType('array<string, mixed>', $first->validated());
    assertType('array<string, mixed>', $last->validated());
    assertType('array<string, mixed>', $items->validated());
    assertType('array<string, mixed>', $empty->validated());
}

function testReturnOfAnotherFunction(
    ReturnInRuleClosure $rule,
    ReturnInEarlierClosure $earlier,
    ReturnInAnonymousClass $class,
    ReturnOnlyInClosure $only,
): void {
    assertType('array{items: array<int|string, mixed>}', $rule->validated());
    assertType('array{title: string}', $earlier->validated());
    assertType('array{title: string}', $class->validated());
    assertType('array<string, mixed>', $only->validated());
}

class KeyInLastReturn extends FormRequest
{
    /** @return array<string, mixed> */
    public function rules(): array
    {
        if ($this->isMethod('PATCH')) {
            return ['note' => 'string'];
        }

        return ['title' => 'required|string', 'note' => 'string'];
    }
}

class KeyInFirstReturn extends FormRequest
{
    /** @return array<string, mixed> */
    public function rules(): array
    {
        if ($this->isMethod('POST')) {
            return ['title' => 'required|string', 'note' => 'string'];
        }

        return ['note' => 'string'];
    }
}

class RequiredInLastReturn extends FormRequest
{
    /** @return array<string, mixed> */
    public function rules(): array
    {
        switch ($this->method()) {
            case 'PATCH':
                return ['title' => 'string'];
            default:
                return ['title' => 'required|string'];
        }
    }
}

class RequiredInFirstReturn extends FormRequest
{
    /** @return array<string, mixed> */
    public function rules(): array
    {
        if ($this->isMethod('POST')) {
            return ['title' => 'required|string'];
        }

        return ['title' => 'sometimes|string'];
    }
}

class RequiredInEveryReturn extends FormRequest
{
    /** @return array<string, mixed> */
    public function rules(): array
    {
        if ($this->isMethod('POST')) {
            return ['title' => 'required|string', 'count' => 'integer'];
        }

        return ['title' => 'required|string', 'count' => 'required|integer'];
    }
}

class TypePerReturn extends FormRequest
{
    /** @return array<string, mixed> */
    public function rules(): array
    {
        if ($this->isMethod('POST')) {
            return ['value' => 'required|integer'];
        }

        return ['value' => 'required|array'];
    }
}

class NullableInFirstReturn extends FormRequest
{
    /** @return array<string, mixed> */
    public function rules(): array
    {
        if ($this->isMethod('POST')) {
            return ['value' => 'present|nullable|string'];
        }

        return ['value' => 'present|string'];
    }
}

class EmptyReturn extends FormRequest
{
    /** @return array<string, mixed> */
    public function rules(): array
    {
        if ($this->isMethod('DELETE')) {
            return [];
        }

        return ['title' => 'required|string'];
    }
}

/** The parent and the child must not be read as the rules of one request. */
class ParentPerReturn extends FormRequest
{
    /** @return array<string, mixed> */
    public function rules(): array
    {
        if ($this->isMethod('PATCH')) {
            return ['author' => 'array'];
        }

        return ['author.name' => 'required|string'];
    }
}

class UnreadableFirstReturn extends FormRequest
{
    /** @return array<string, mixed> */
    public function rules(): array
    {
        if ($this->isMethod('PATCH')) {
            return $this->patchRules();
        }

        return ['title' => 'required|string'];
    }

    /** @return array<string, mixed> */
    private function patchRules(): array
    {
        return ['title' => 'string'];
    }
}

class UnreadableLastReturn extends FormRequest
{
    /** @return array<string, mixed> */
    public function rules(): array
    {
        $rules = ['other' => 'required|string'];

        if ($this->isMethod('PATCH')) {
            return ['title' => 'required|string'];
        }

        return $rules;
    }
}

class UnreadableItems extends UnreadableLastReturn
{
    /** @return array<string, mixed> */
    public function rules(): array
    {
        if ($this->isMethod('PATCH')) {
            return [...parent::rules()];
        }

        return ['title' => 'required|string'];
    }
}

class OnlyEmptyReturn extends FormRequest
{
    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [];
    }
}

class ReturnInRuleClosure extends FormRequest
{
    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'items' => 'required|array',
            'items.*' => Rule::forEach(function () {
                return ['id' => 'required|integer'];
            }),
        ];
    }
}

class ReturnInEarlierClosure extends FormRequest
{
    /** @return array<string, mixed> */
    public function rules(): array
    {
        $build = function (): array {
            return ['other' => 'required|integer'];
        };

        $build();

        return ['title' => 'required|string'];
    }
}

class ReturnInAnonymousClass extends FormRequest
{
    /** @return array<string, mixed> */
    public function rules(): array
    {
        $builder = new class {
            /** @return array<string, mixed> */
            public function rules(): array
            {
                return ['other' => 'required|integer'];
            }
        };

        $builder->rules();

        return ['title' => 'required|string'];
    }
}

class ReturnOnlyInClosure extends FormRequest
{
    /** @return array<string, mixed> */
    public function rules(): array
    {
        return collect(['title', 'body'])->mapWithKeys(function (string $field): array {
            return ['title' => 'required|string'];
        })->all();
    }
}
