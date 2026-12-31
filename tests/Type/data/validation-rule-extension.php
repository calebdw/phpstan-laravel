<?php

declare(strict_types=1);

namespace ValidationRuleExtension;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\File;
use Stringable;

use function PHPStan\Testing\assertType;

/** A rule builder that the rules() parser cannot read. Its calls do nothing at runtime. */
final class Field implements ValidationRule
{
    public static function string(): self
    {
        return new self();
    }

    public static function any(): self
    {
        return new self();
    }

    public static function list(): self
    {
        return new self();
    }

    public static function except(string $value): self
    {
        return new self();
    }

    /** @param list<mixed> $values */
    public static function oneOf(array $values): self
    {
        return new self();
    }

    public function required(): self
    {
        return $this;
    }

    public function nullable(): self
    {
        return $this;
    }

    public function sometimes(): self
    {
        return $this;
    }

    public function excludeIf(string $field, string $value): self
    {
        return $this;
    }

    public function token(): self
    {
        return $this;
    }

    public function requiredToken(): self
    {
        return $this;
    }

    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
    }
}

enum Size: string
{
    case Small = '1';
    case Large = 'large';
}

/** Accepts null by itself, and does not make the other rules of the field skip it. */
final class Blank implements ValidationRule
{
    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
    }
}

/** Accepts an array, but Laravel does not see a plain `array` rule. */
final class HasKeys implements Stringable
{
    public function __toString(): string
    {
        return 'required_array_keys:a';
    }
}

/** Extends a rule that the parser reads as an uploaded file, and accepts a string. */
final class Base64File extends File
{
}

final class UnknownRule implements ValidationRule
{
    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
    }
}

/** @param numeric-string $numeric */
function inline(Request $request, bool $flag, int $number, string $numeric, bool|float|int|string $scalar): void
{
    $data = $request->validate([
        'name' => Field::string()->required(),
        'note' => Field::string(),
        'nick' => Field::string()->nullable()->required(),
        'excluded' => Field::string()->required()->excludeIf('name', 'a'),
        'tags' => Field::list()->required()->nullable(),
        'tags.*' => Field::string(),
    ]);
    assertType('array{name: string, note?: string, nick: string|null, excluded?: string, tags: list<string>|null}', $data);

    assertType('array{listed: string, maybe?: string, both_branches: int|string}', Validator::make([], [
        'listed' => ['required', Field::string()],
        'maybe' => ['sometimes', Field::string()->required()],
        'both_branches' => $flag ? Field::string()->required() : ['integer', Field::any()->required()],
    ])->validated());

    // Separate rules of one field narrow each other. `in`, `enum` and `integer` compare strings, so `in:1` accepts '1', 1, 1.0 and true.
    assertType("array{narrowed: numeric-string, partial: 1|'1', listed: '1'|'2', no_overlap: 1|2, two_rules: 1, loose: '1'|bool, wide: 1|2|'1'|'2', scalar: 1|2|'1'|'2'|float|true, words: 'high'|'low', except: 'high', enum: 1|'large', exact: '0'|'1', integer: 1|1.0|true, range: int<1, 5>, accepted: true, cast: '1'|'2', contradicted: array<int|string, mixed>|string}", $request->validate([
        'narrowed' => ['integer', Field::string()->required()],
        'partial' => ['in:1,2', Field::oneOf([1, '1'])->required()],
        'listed' => ['in:1,2', Field::string()->required()],
        'no_overlap' => ['in:1,2', Field::oneOf([1, 2])->required()],
        'two_rules' => ['in:1,2', Field::oneOf([1, 2])->required(), Field::oneOf([1, '1'])],
        'loose' => ['in:,1', Field::oneOf([true, false, '1', 3, []])->required()],
        'wide' => ['in:1,2', Field::oneOf([$number, $numeric])->required()],
        'scalar' => ['in:1,2', Field::oneOf([$scalar])->required()],
        'words' => ['in:low,high', Field::oneOf([$scalar])->required()],
        'except' => ['in:low,high', Field::except('low')->required()],
        'enum' => [Rule::enum(Size::class), Field::oneOf([1, 2, 'large'])->required()],
        'exact' => ['boolean', Field::string()->required()],
        'integer' => ['integer', Field::oneOf([1, 1.0, true, false, 'x'])->required()],
        'range' => ['integer|between:1,5', Field::oneOf([$number])->required()],
        'accepted' => ['accepted', Field::oneOf([true, 1.0])],
        'cast' => [Rule::in([1, 2]), Field::string()->required()],
        'contradicted' => ['array', Field::string()->required()],
    ]));

    // The parser does not read a rule that an extension handles.
    assertType('array{file: string}', $request->validate(['file' => ['required', new Base64File()]]));

    // A rule that accepts null is not `nullable`: the other rules still run for null.
    assertType('array{nullable: string|null, untyped: string|null, blank: string|null, strict: string, parent: string|null}', $request->validate([
        'nullable' => ['present', 'string', Field::any()->nullable()],
        'untyped' => [Field::any()->nullable(), Field::string()->required()],
        'blank' => ['present', new Blank()],
        'strict' => ['present', 'string', new Blank()],
        'parent' => ['present', new Blank()],
        'parent.a' => 'string',
    ]));

    // An extension is never asked about a closure.
    assertType('array{unknown?: mixed, closure?: mixed}', $request->validate([
        'unknown' => new UnknownRule(),
        'closure' => [static fn (string $attribute, mixed $value, Closure $fail): mixed => $value],
    ]));

    // `sometimes` skips the rules of an absent key, but not the rules of its children. An exclusion drops those too.
    assertType('array{both?: string, sibling?: string, info?: array{status?: string}, profile: array{name: string}, editor?: array{name: string}}', $request->validate([
        'both' => Field::string()->required()->sometimes(),
        'sibling' => ['required', Field::string()->sometimes()],
        'info' => 'required|array',
        'info.status' => ['required', Field::string()->sometimes()],
        'profile' => Field::any()->sometimes(),
        'profile.name' => Field::string()->required(),
        'editor' => Field::any()->excludeIf('plain', '1'),
        'editor.name' => Field::string()->required(),
    ]));

    // validated() drops an `array` or `list` parent whose children are all absent, and keeps every other parent.
    assertType('array{pair?: array{0?: string}, keys: array{a?: string}, kept: array{string}, plain_pair?: array{0?: string}}', $request->validate([
        'pair' => Field::list()->required(),
        'pair.0' => Field::string(),
        'keys' => ['required', new HasKeys()],
        'keys.a' => Field::string(),
        'kept' => Field::list()->required(),
        'kept.0' => Field::string()->required(),
        'plain_pair' => 'required|list',
        'plain_pair.0' => 'string',
    ]));

    // Two extensions that read one rule give alternatives.
    assertType('array{rule?: string, promised: string, types?: int|non-empty-string, nullable?: string|null, sometimes?: string, excluded?: array{a: string}, stripped?: array{a?: string}|non-empty-string}', $request->validate([
        'rule' => Field::string()->required()->token(),
        'promised' => Field::string()->required()->requiredToken(),
        'types' => Field::oneOf([$number])->token(),
        'nullable' => Field::string()->nullable()->token(),
        'sometimes' => ['required', Field::string()->sometimes()->token()],
        'excluded' => Field::any()->excludeIf('plain', '1')->token(),
        'excluded.a' => 'required|string',
        'stripped' => ['required', Field::list()->token()],
        'stripped.a' => 'string',
    ]));
}

function formRequest(FieldRequest $request): void
{
    assertType('array{name: string, unknown?: mixed, tags: list<int|numeric-string>|null}', $request->validated());
}

class FieldRequest extends FormRequest
{
    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'name' => Field::string()->required(),
            'unknown' => new UnknownRule(),
            'tags' => Field::list()->required()->nullable(),
            'tags.*' => 'integer',
        ];
    }
}

/** The rules read the request, so PHPStan asks for this shape again before it is done. */
function selfReading(SelfReadingRequest $request): void
{
    $data = $request->validated();

    assertType('array{name: string, title: string, file: string, properties?: mixed, method?: mixed, ...<string, mixed>}', $data);
    assertType('string', $request->name);
    assertType('string', $request->title);
    assertType('string', $request->file);
}

class SelfReadingRequest extends FormRequest
{
    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'name' => 'required|string',
            'title' => Field::string()->required(),
            'file' => ['required', new Base64File()],
            'properties' => Field::oneOf([$this->name, $this->title, $this->file]),
            'method' => Field::oneOf([$this->validated()]),
            $this->validated('name') . '_key' => 'string',
        ];
    }

    public function inside(): void
    {
        assertType('string', $this->name);
    }
}
