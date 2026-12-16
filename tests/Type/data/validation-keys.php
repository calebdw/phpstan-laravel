<?php

declare(strict_types=1);

namespace ValidationKeys;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;

use function PHPStan\Testing\assertType;

function testConstantKeys(ConstantKeys $constants, OverriddenConstant $overridden): void
{
    assertType("array{title: string, note?: string, author: array{name: string, age?: int|numeric-string}, draft: 'a', 7: string}", $constants->validated());
    assertType('string', $constants->validated('title'));
    assertType('string', $constants->title);
    assertType('array{title: string}', $constants->safe(['title']));

    // `self` is the class that declares rules().
    assertType('array{title: string}', $overridden->validated());
}

function testParentRules(
    ChildRules $child,
    GrandchildRules $grandchild,
    ParentRulesLast $last,
    ChildOfEmptyRules $ofEmpty,
    ChildOfConstantKeys $ofConstants,
): void {
    assertType('array{title?: string|null, note?: string, extra: string}', $child->validated());
    assertType('array{title: string, note?: string, extra: string}', $grandchild->validated());
    assertType('array{title: string, note?: string}', $last->validated());
    assertType('array{extra: string}', $ofEmpty->validated());

    // A spread numbers integer keys again, after the keys in front of it.
    assertType("array{3: int|numeric-string, title: string, note?: string, author: array{name: string, age?: int|numeric-string}, draft: 'a', 4: string}", $ofConstants->validated());
}

function testUnreadKeysLeaveTheShapeOpen(
    UnreadSpread $spread,
    UnreadRulesOfOtherClass $otherClass,
    UnreadParentMethod $otherMethod,
    UnreadKey $key,
    UnreadLateStaticKey $static,
    UnreadParentReturns $parent,
    ChildOfUnreadKey $child,
    UnreadInOneReturn $returns,
    UnreadInEveryReturn $every,
): void {
    assertType('array{title: string, ...<string, mixed>}', $spread->validated());
    assertType('mixed', $spread->validated()['name']);
    assertType('mixed', $spread->validated('name'));
    assertType('string', $spread->title);
    assertType('array{title: string, name?: mixed}', $spread->safe(['title', 'name']));

    assertType('array{title: string, note?: string, ...<string, mixed>}', $otherClass->validated());
    assertType('array{title: string, ...<string, mixed>}', $otherMethod->validated());
    assertType('array{title: string, settings: array{theme: string, ...<string, mixed>}, tags: array{first: string, ...<string, mixed>}, items?: array<int|string, array{id: int|numeric-string, ...<string, mixed>}>, ...<string, mixed>}', $key->validated());
    assertType('array{title: string, ...<string, mixed>}', $static->validated());
    assertType('array{title: string, ...<string, mixed>}', $parent->validated());
    assertType('array{extra: string, title: string, settings: array{theme: string, ...<string, mixed>}, tags: array{first: string, ...<string, mixed>}, items?: array<int|string, array{id: int|numeric-string, ...<string, mixed>}>, ...<string, mixed>}', $child->validated());
    assertType('array{note: string}|array{title: string, ...<string, mixed>}', $returns->validated());

    // PHPStan joins two open shapes into one, without the key that one of them lacks.
    assertType('array{title: int|string, ...<string, mixed>}', $every->validated());
    assertType('int|string', $every->title);
    assertType('string', $every->note);
}

/** @param array<string, string> $rules */
function testInline(Request $request, array $rules, string $name): void
{
    assertType('array{title: string, name: string}', $request->validate([
        ConstantKeys::TITLE => 'required|string',
        Field::Name->value => 'required|string',
    ]));

    $key = 'title';
    assertType('array{title: string}', $request->validate([$key => 'required|string']));

    foreach (['title', 'note'] as $key) {
        assertType('array{id: int|numeric-string, title?: string, note?: string}', $request->validate(['id' => 'required|integer', $key => 'string']));
    }

    assertType('array{title: string, ...<string, mixed>}', $request->validate(['title' => 'required|string', ...$rules]));
    assertType('array{7: string, ...<string, mixed>}', $request->validate([7 => 'required|string', ...$rules]));
    assertType('array{title: string, ...<string, mixed>}', Validator::make([], ['title' => 'required|string', $name => 'string'])->validated());
}

enum Field: string
{
    case Name = 'name';
}

class ConstantKeys extends FormRequest
{
    public const string TITLE = 'title';

    private const string AUTHOR = 'author.';

    private const int POSITION = 7;

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            self::TITLE => 'required|string',
            OtherKeys::NOTE => 'string',
            self::AUTHOR . 'name' => 'required|string',
            self::AUTHOR . OtherKeys::AGE => 'integer',
            'dra' . 'ft' => 'required|in:a',
            self::POSITION => 'required|string',
        ];
    }
}

class ChildOfConstantKeys extends ConstantKeys
{
    /** @return array<array-key, mixed> */
    public function rules(): array
    {
        return [3 => 'required|integer', ...parent::rules()];
    }
}

final class OtherKeys
{
    public const string NOTE = 'note';

    public const string AGE = 'age';
}

class DeclaresConstant extends FormRequest
{
    protected const KEY = 'title';

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [self::KEY => 'required|string'];
    }
}

class OverriddenConstant extends DeclaresConstant
{
    protected const KEY = 'other';
}

class ParentRules extends FormRequest
{
    /** @return array<string, mixed> */
    public function rules(): array
    {
        return ['title' => 'required|string', 'note' => 'string'];
    }
}

class ChildRules extends ParentRules
{
    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [...parent::rules(), 'title' => 'nullable|string', 'extra' => 'required|string'];
    }
}

class GrandchildRules extends ChildRules
{
    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [...parent::rules(), 'title' => 'required|string'];
    }
}

class ParentRulesLast extends ParentRules
{
    /** @return array<string, mixed> */
    public function rules(): array
    {
        return ['title' => 'integer', ...parent::rules()];
    }
}

class EmptyRules extends FormRequest
{
    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [];
    }
}

class ChildOfEmptyRules extends EmptyRules
{
    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [...parent::rules(), 'extra' => 'required|string'];
    }
}

class UnreadSpread extends FormRequest
{
    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [...$this->profileRules(), 'title' => 'required|string'];
    }

    /** @return array<string, mixed> */
    private function profileRules(): array
    {
        return ['name' => 'required|string'];
    }
}

class UnreadRulesOfOtherClass extends ParentRules
{
    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [...SharedRules::rules(), ...parent::rules()];
    }
}

class UnreadParentMethod extends ParentRules
{
    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [...parent::messages(), 'title' => 'required|string'];
    }
}

class SharedRules
{
    /** @return array<string, mixed> */
    public static function rules(): array
    {
        return ['name' => 'required|string'];
    }
}

class UnreadKey extends FormRequest
{
    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'title' => 'required|string',
            'settings.theme' => 'required|string',
            'settings.' . $this->method() => 'string',
            'tags' => 'required|array',
            'tags.first' => 'required|string',
            'items.*.id' => 'required|integer',
        ];
    }
}

class ChildOfUnreadKey extends UnreadKey
{
    /** @return array<string, mixed> */
    public function rules(): array
    {
        return ['extra' => 'required|string', ...parent::rules()];
    }
}

/** A child class can give the constant another value. */
class UnreadLateStaticKey extends FormRequest
{
    protected const KEY = 'other';

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return ['title' => 'required|string', static::KEY => 'string'];
    }
}

class ReturnsPerMethod extends FormRequest
{
    /** @return array<string, mixed> */
    public function rules(): array
    {
        if ($this->isMethod('PATCH')) {
            return ['note' => 'string'];
        }

        return ['note' => 'required|string'];
    }
}

class UnreadParentReturns extends ReturnsPerMethod
{
    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [...parent::rules(), 'title' => 'required|string'];
    }
}

class UnreadInOneReturn extends UnreadSpread
{
    /** @return array<string, mixed> */
    public function rules(): array
    {
        if ($this->isMethod('PATCH')) {
            return ['note' => 'required|string'];
        }

        return [...$this->all(), 'title' => 'required|string'];
    }
}

class UnreadInEveryReturn extends FormRequest
{
    /** @return array<string, mixed> */
    public function rules(): array
    {
        if ($this->isMethod('PATCH')) {
            return [...$this->all(), 'title' => 'required|integer', 'note' => 'string'];
        }

        return [...$this->all(), 'title' => 'required|string'];
    }
}

/**
 * @param 'title'|'note' $key
 * @param 'title'|int    $opaque
 */
function testKeyAlternatives(Request $request, string $key, string|int $opaque): void
{
    assertType('array{title?: string, note?: string}', $request->validate([$key => 'required|string']));
    assertType('array{title?: int|numeric-string, note?: int|numeric-string}', Validator::make([], [$key => 'integer'])->validated());
    assertType('array{title?: int|string, note?: string}', $request->validate(['title' => 'required|integer', $key => 'string']));
    assertType('array{title: int|string, note?: string}', $request->validate(['title' => 'required|integer', $key => 'required|string']));
    assertType('array{title: string, note?: string}', $request->validate([$key => 'integer', 'title' => 'required|string', 'note' => 'string']));
    assertType('array{id: string, ...<string, mixed>}', $request->validate(['id' => 'required|string', $opaque => 'string']));
}

class ConditionalKey extends FormRequest
{
    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            ($this->isMethod('PATCH') ? 'title' : 'note') => 'required|string',
        ];
    }
}

function testConditionalKey(ConditionalKey $request): void
{
    assertType('array{title?: string, note?: string}', $request->validated());
}

final class ResolvedKeys extends DeclaresConstant
{
    private const array KEYS = ['note' => 'note'];

    final protected const string FINAL_KEY = 'final';

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            parent::KEY => 'required|string',
            Field::Name->value => 'required|string',
            static::FINAL_KEY => 'required|integer',
            ...[self::KEYS['note'] => 'string'],
        ];
    }
}

function testResolvedKeys(ResolvedKeys $request): void
{
    assertType('array{title: string, name: string, final: int|numeric-string, note?: string}', $request->validated());
}

/**
 * @param 'author.name'|'author.email' $key
 * @param 1|2                         $position
 */
function testNestedAndIntegerKeys(Request $request, string $key, int $position): void
{
    assertType('array{author?: array{name?: string, email?: string}}', $request->validate([$key => 'required|string']));
    assertType('array{1?: string, 2?: string}', $request->validate([$position => 'required|string']));
    assertType('array{title: string, note?: int|numeric-string}', $request->validate([
        ...['title' => 'integer', ...['note' => 'integer']],
        'title' => 'required|string',
    ]));
}

class MethodKeys extends FormRequest
{
    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [$this->key() => 'required|string'];
    }

    /** @return 'email'|'phone' */
    private function key(): string
    {
        return $this->isMethod('PATCH') ? 'email' : 'phone';
    }
}

function testMethodKeys(MethodKeys $request): void
{
    assertType('array{email?: string, phone?: string}', $request->validated());
}
