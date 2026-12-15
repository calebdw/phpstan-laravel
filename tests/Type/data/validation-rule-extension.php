<?php

declare(strict_types=1);

namespace ValidationRuleExtension;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;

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

    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
    }
}

/** Runs for an absent key and accepts it, so it does not make the key required. */
final class Token implements ValidationRule
{
    public bool $implicit = true;

    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
    }
}

final class UnknownRule implements ValidationRule
{
    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
    }
}

/** @param 'low'|'high' $level */
function inline(Request $request, bool $flag, string $level): void
{
    $data = $request->validate([
        'name' => Field::string()->required(),
        'note' => Field::string(),
        'nick' => Field::string()->nullable()->required(),
        'plain' => 'required|string',
    ]);
    assertType('array{name: string, note?: string, nick: string|null, plain: string}', $data);
    assertType('string', $request->name);

    assertType('array{listed: string, maybe?: string, excluded?: string, branch?: string, both_branches: int|string}', Validator::make([], [
        'listed' => ['required', Field::string()],
        'maybe' => ['sometimes', Field::string()->required()],
        'excluded' => ['exclude_if:plain,1', Field::string()->required()],
        'branch' => $flag ? Field::string()->required() : 'string',
        'both_branches' => $flag ? Field::string()->required() : ['integer', Field::any()->required()],
    ])->validated());

    assertType("array{narrowed: numeric-string, contradicted: 1|2|'1'|'2'}", [
        'narrowed' => $request->validate(['a' => ['integer', Field::string()->required()]])['a'],
        'contradicted' => $request->validate(['a' => ['in:1,2', Field::oneOf([1, 2])->required()]])['a'],
    ]);

    assertType('array{unknown?: mixed, implicit?: non-empty-string}', $request->validate([
        'unknown' => new UnknownRule(),
        'implicit' => new Token(),
    ]));

    // A rule that can leave its key out wins from `required`, and from a required child.
    assertType('array{both?: string, sibling?: string, info?: array{status?: string}, editor?: array{name: string}, author: array{name: string}}', $request->validate([
        'both' => Field::string()->required()->sometimes(),
        'sibling' => ['required', Field::string()->sometimes()],
        'info' => 'required|array',
        'info.status' => ['required', Field::string()->sometimes()],
        'editor' => Field::any()->excludeIf('plain', '1'),
        'editor.name' => Field::string()->required(),
        'author' => Field::any(),
        'author.name' => Field::string()->required(),
    ]));

    // validated() can drop an array parent whose children are all absent.
    assertType('array{pair?: array{0?: string}, loose?: array{a?: string}, kept: array{string}, plain_pair?: array{0?: string}}', $request->validate([
        'pair' => Field::list()->required(),
        'pair.0' => Field::string(),
        'loose' => Field::any()->required(),
        'loose.a' => Field::string(),
        'kept' => Field::list()->required(),
        'kept.0' => Field::string()->required(),
        'plain_pair' => 'required|list',
        'plain_pair.0' => 'string',
    ]));

    // Two extensions on one field, and on one rule.
    assertType('array{field: non-empty-string, rule: non-empty-string}', $request->validate([
        'field' => [Field::string()->required(), new Token()],
        'rule' => Field::string()->required()->token(),
    ]));

    assertType('array{tags: list<int|numeric-string>|null, level: \'high\'|\'low\'}', $request->validate([
        'tags' => Field::list()->required()->nullable(),
        'tags.*' => 'integer',
        'level' => Field::oneOf([$level])->required(),
    ]));
}

function formRequest(FieldRequest $request): void
{
    assertType('array{name: string, note?: string, nick: string|null, plain: string, unknown?: mixed, implicit?: non-empty-string, tags: list<int|numeric-string>|null, level: mixed}', $request->validated());
    assertType('string', $request->name);
}

class FieldRequest extends FormRequest
{
    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'name' => Field::string()->required(),
            'note' => Field::string(),
            'nick' => Field::string()->nullable()->required(),
            'plain' => 'required|string',
            'unknown' => new UnknownRule(),
            'implicit' => new Token(),
            'tags' => Field::list()->required()->nullable(),
            'tags.*' => 'integer',
            'level' => Field::oneOf(['low', 'high'])->required(),
        ];
    }
}
