<?php

declare(strict_types=1);

namespace ValidationArrayParents;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\ArrayRule;

use function PHPStan\Testing\assertType;

/** With `array`, Laravel checks `in` against each item. */
function testInOnAnArray(bool $flag, ValidationRule $custom): void
{
    $array = Rule::array();

    $validated = Validator::make([], [
        'string' => 'required|array|in:a,b',
        'list' => 'required|list|array|in:a,b',
        'object' => ['required', Rule::array(), Rule::in(['a', 'b'])],
        'variable' => ['required', $array, 'in:a,b'],
        'keys' => ['required', 'array:x,y', Rule::in([1, 2])],
        'nullable' => 'present|nullable|array|in:a',
        'either' => ['required', 'in:a,b', $flag ? 'array' : 'string'],
        'custom' => ['required', $custom, 'in:a,b'],
        'any' => ['required', Rule::array()],
    ])->validated();

    assertType("array<int|string, 'a'|'b'|Stringable>", $validated['string']);
    assertType("list<'a'|'b'|Stringable>", $validated['list']);
    assertType("array<int|string, 'a'|'b'|Stringable>", $validated['object']);
    assertType("array<int|string, 'a'|'b'|Stringable>", $validated['variable']);
    assertType("array<int|string, 1|2|'1'|'2'|float|Stringable|true>", $validated['keys']);
    assertType("array<int|string, 'a'|Stringable>|null", $validated['nullable']);
    assertType("'a'|'b'|array<int|string, 'a'|'b'|Stringable>", $validated['either']);
    assertType("'a'|'b'", $validated['custom']);
    assertType('array<int|string, mixed>', $validated['any']);
}

function testLooseInComparisons(string $allowed): void
{
    $validated = Validator::make([], [
        'numeric' => 'required|array|in:1,2',
        'numeric_list' => 'required|list|array|in:1,2',
        'numeric_strings' => ['required', Rule::array(), Rule::in(['1', '2'])],
        'mixed' => 'required|array|in:a,1',
        'empty' => 'required|array|in:',
        'dynamic' => ['required', Rule::array(), Rule::in([$allowed])],
        'partly_dynamic' => ['required', Rule::array(), Rule::in(['a', $allowed])],
        'nonfinite' => 'required|array|in:INF,-INF,NAN',
        'resource' => 'required|array|in:Resource id #1',
        'negative_zero' => 'required|array|in:-1,0',
        'formatted' => 'required|array|in:01,+1,1.0',
        'two' => 'required|array|in:2',
    ])->validated();

    assertType("array<int|string, 1|2|'1'|'2'|float|Stringable|true>", $validated['numeric']);
    assertType("list<1|2|'1'|'2'|float|Stringable|true>", $validated['numeric_list']);
    assertType("array<int|string, 1|2|'1'|'2'|float|Stringable|true>", $validated['numeric_strings']);
    assertType("array<int|string, 1|'1'|'a'|float|Stringable|true>", $validated['mixed']);
    assertType("array<int|string, ''|Stringable|false|null>", $validated['empty']);
    assertType('array<int|string, mixed>', $validated['dynamic']);
    assertType('array<int|string, mixed>', $validated['partly_dynamic']);
    assertType("array<int|string, -INF|INF|NAN|'-INF'|'INF'|'NAN'|Stringable>", $validated['nonfinite']);
    assertType("array<int|string, 'Resource id #1'|resource|Stringable>", $validated['resource']);
    assertType("array<int|string, -1|0|'-1'|'0'|float|Stringable>", $validated['negative_zero']);
    assertType("array<int|string, '+1'|'01'|'1.0'|float|Stringable>", $validated['formatted']);
    assertType("array<int|string, 2|'2'|float|Stringable>", $validated['two']);
}

function testSpreadsInTheRulesOfAField(bool $flag): void
{
    $validator = Validator::make([], [
        'excluded' => ['required', ...['exclude_if:flag,1', 'string']],
        'nested' => [...['required', ...['nullable', 'string']]],
        'either' => ['required', ...($flag ? ['string'] : ['integer', 'exclude_if:flag,1'])],
        'empty' => ['required', 'string', ...[]],
    ]);

    assertType('array{excluded?: string, nested: string|null, either?: int|string, empty: string}', $validator->validated());
}

/** validated() builds the list again from the items it keeps. */
function testListsWithRulesForItems(): void
{
    $named = Validator::make([], [
        'second' => 'required|list',
        'second.1' => 'required|string',
        'reversed' => 'required|list',
        'reversed.1' => 'required|string',
        'reversed.0' => 'required|string',
        'pair' => 'list',
        'pair.0' => 'string',
        'pair.1' => 'string',
        'excluded' => 'list',
        'excluded.0' => 'exclude_if:flag,1|string',
        'excluded.1' => 'string',
    ])->validated();

    assertType('array{1: string}', $named['second']);
    assertType('array{1: string, 0: string}', $named['reversed']);
    assertType('list{0?: string, 1?: string}', $named['pair'] ?? []);
    assertType('array{0?: string, 1?: string}', $named['excluded'] ?? []);

    $scalars = Validator::make([], [
        'string' => 'list',
        'string.*' => 'string',
        'excluded' => 'list',
        'excluded.*' => 'exclude_if:flag,1|string',
    ])->validated();

    assertType('list<string>', $scalars['string'] ?? []);
    assertType('array<int|string, string>', $scalars['excluded'] ?? []);

    $arrays = Validator::make([], [
        'required' => 'list',
        'required.*.name' => 'required|string',
        'required.*.note' => 'string',
        'keyed' => 'list',
        'keyed.*' => 'required|array:name,note',
        'keyed.*.name' => 'string',
        'matrix' => 'list',
        'matrix.*' => 'required|list',
        'matrix.*.*' => 'required|integer',
        'optional' => 'list',
        'optional.*.name' => 'string',
        'stripped' => 'list',
        'stripped.*' => 'required|array',
        'stripped.*.name' => 'string',
        'excluded' => 'list',
        'excluded.*' => 'exclude_if:excluded.*.draft,1|array',
        'excluded.*.name' => 'required|string',
    ])->validated();

    assertType('list<array{name: string, note?: string}>', $arrays['required'] ?? []);
    assertType('list<array{name?: string}>', $arrays['keyed'] ?? []);
    assertType('list<list<int|numeric-string>>', $arrays['matrix'] ?? []);
    assertType('array<int|string, array{name?: string}>', $arrays['optional'] ?? []);
    assertType('array<int|string, array{name?: string}>', $arrays['stripped'] ?? []);
    assertType('array<int|string, array{name: string}>', $arrays['excluded'] ?? []);
}

/** Child rules do not apply to a parent that is not an array. */
function testParentsThatAreNotArrays(bool $flag): void
{
    $validated = Validator::make([], [
        'string' => 'required|string',
        'string.*' => 'integer',
        'nullable' => 'present|nullable|string',
        'nullable.*.id' => 'integer',
        'either' => ['required', $flag ? 'list' : 'string'],
        'either.*' => 'integer',
        'child' => ['required', $flag ? 'array' : 'string'],
        'child.id' => 'required|integer',
        'items.*' => 'string',
        'items.*.id' => 'integer',
    ])->validated();

    assertType('string', $validated['string']);
    assertType('string|null', $validated['nullable']);
    assertType('array<int|string, int|numeric-string>|string', $validated['either']);
    assertType('array{id: int|numeric-string}', $validated['child']);
    assertType('array<int|string, string>', $validated['items'] ?? []);
}

function testFormRequest(ArrayParentsRequest $request): void
{
    assertType("array{object: array<int|string, 'a'|'b'|Stringable>, new: array<int|string, 'a'|'b'|Stringable>, excluded?: string, second: array{1: string}, text: string}", $request->validated());
}

class ArrayParentsRequest extends FormRequest
{
    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'object' => ['required', Rule::array(), Rule::in(['a', 'b'])],
            'new' => ['required', new ArrayRule(['x', 'y']), 'in:a,b'],
            'excluded' => ['required', ...['exclude_if:flag,1', 'string']],
            'second' => 'required|list',
            'second.1' => 'required|string',
            'text' => 'required|string',
            'text.*' => 'integer',
        ];
    }
}

class NumericArrayRequest extends FormRequest
{
    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'ids' => 'required|array|in:1,2',
            'keys' => ['required', Rule::array(), Rule::in([1, 2])],
            'partly_dynamic' => ['required', Rule::array(), Rule::in(['a', $this->input('allowed')])],
        ];
    }
}

function testNumericArrayRequest(NumericArrayRequest $request): void
{
    assertType("array{ids: array<int|string, 1|2|'1'|'2'|float|Stringable|true>, keys: array<int|string, 1|2|'1'|'2'|float|Stringable|true>, partly_dynamic: array<int|string, mixed>}", $request->validated());
}
