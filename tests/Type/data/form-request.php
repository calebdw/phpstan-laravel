<?php

declare(strict_types=1);

namespace FormRequest;

use App\User;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Enum;

use function PHPStan\Testing\assertType;

function test(FormRequest $request, AuthedRequest $authedRequest, StorePostRequest $post): void
{
    assertType('Illuminate\Support\ValidatedInput', $request->safe());
    assertType('array{key: mixed}', $request->safe(['key']));
    assertType('array<string, mixed>', $request->validated());

    // A narrowed user() override is respected; the base returns the union.
    assertType('App\User', $authedRequest->user());
    assertType('App\Admin|App\User|null', $request->user());

    assertType('array{title: string, body?: string|null, age?: int|numeric-string, status: \'draft\'|\'published\', kind: \'draft\'|\'published\', priority: 1|2|\'1\'|\'2\', role: \'admin\'|\'user\', size?: int<1, 10>|numeric-string, color?: \'blue\'|\'red\', tags?: array<int|string, string>, author: array{name: string}, avatar?: Illuminate\Http\UploadedFile}', $post->validated());
    assertType('string', $post->validated('title'));
    assertType('string', $post->title);
    assertType('string|null', $post->body);
    assertType('int|numeric-string', $post->age);
    assertType("'draft'|'published'", $post->status);
    assertType("'draft'|'published'", $post->kind);
    assertType("1|2|'1'|'2'", $post->priority);
    assertType("'admin'|'user'", $post->role);
    assertType('int<1, 10>|numeric-string', $post->size);
    assertType("'blue'|'red'", $post->color);
    assertType('array<int|string, string>', $post->tags);
    assertType('array{name: string}', $post->author);

    assertType('Illuminate\Support\ValidatedInput<array{title: string, body?: string|null, age?: int|numeric-string, status: \'draft\'|\'published\', kind: \'draft\'|\'published\', priority: 1|2|\'1\'|\'2\', role: \'admin\'|\'user\', size?: int<1, 10>|numeric-string, color?: \'blue\'|\'red\', tags?: array<int|string, string>, author: array{name: string}, avatar?: Illuminate\Http\UploadedFile}>', $post->safe());
    assertType('array{title: string, body?: string|null}', $post->safe(['title', 'body']));
    assertType('array{title: string, body?: string|null, age?: int|numeric-string, status: \'draft\'|\'published\', kind: \'draft\'|\'published\', priority: 1|2|\'1\'|\'2\', role: \'admin\'|\'user\', size?: int<1, 10>|numeric-string, color?: \'blue\'|\'red\', tags?: array<int|string, string>, author: array{name: string}, avatar?: Illuminate\Http\UploadedFile}', $post->safe()->all());
}

/** @param array{'title'}|array{'body'} $keys */
function safeAlternatives(FormRequest $request, StorePostRequest $post, array $keys): void
{
    assertType('array{body: mixed}|array{title: mixed}', $request->safe($keys));
    assertType('array{body?: string|null}|array{title: string}', $post->safe($keys));
    assertType('array{}', $request->safe([]));
    assertType('array{}', $post->safe([]));
}

/** @param array{0?: 'title'} $keys */
function safeOptionalKeys(FormRequest $request, StorePostRequest $post, array $keys): void
{
    assertType('array{}|array{title: mixed}', $request->safe($keys));
    assertType('array{}|array{title: string}', $post->safe($keys));
}

/** only() leaves out a key without a rule, and rebuilds the nesting of a dotted one. */
function safeKeys(FormRequest $request, StorePostRequest $post): void
{
    assertType('array{}', $post->safe(['other']));
    assertType('array{title: string}', $post->safe(['title', 'other']));
    assertType('array<string, mixed>', $post->safe(['author.name']));
    assertType('array<string, mixed>', $request->safe(['author.name']));
}

/** The rules of one request say nothing about what the other validates. */
function unreadableRules(StorePostRequest|UnreadableRequest $either): void
{
    assertType('array<string, mixed>', $either->validated());
    assertType('mixed', $either->validated('title'));
    assertType('Illuminate\Support\ValidatedInput', $either->safe());
    assertType('array{title: mixed}', $either->safe(['title']));
}

class UnreadableRequest extends FormRequest
{
    /** @return array<string, mixed> */
    public function rules(): array
    {
        return $this->sharedRules();
    }

    /** @return array<string, mixed> */
    private function sharedRules(): array
    {
        return ['zip' => 'required|string'];
    }
}

function overridden(OverriddenRequest $request, OverriddenRequest|AuthorRequest $either): void
{
    assertType('array{name: string}|array{own: 1}', $either->validated());
    assertType('array{name: string}|FormRequest\OverriddenInput', $either->safe(['name']));
    assertType('array{own: 1}', $request->validated());
    assertType('FormRequest\OverriddenInput', $request->safe());
    assertType('FormRequest\OverriddenInput', $request->safe(['title']));
}

class OverriddenInput
{
}

class AuthorRequest extends FormRequest
{
    /** @return array<string, string> */
    public function rules(): array
    {
        return ['name' => 'required|string'];
    }
}

class OverriddenRequest extends FormRequest
{
    /** @return array<string, string> */
    public function rules(): array
    {
        return ['title' => 'required|string'];
    }

    /** @return array{own: 1} */
    public function validated($key = null, $default = null): array
    {
        return ['own' => 1];
    }

    public function safe(?array $keys = null): OverriddenInput
    {
        return new OverriddenInput();
    }
}

/** Narrows user() to a concrete model. */
class AuthedRequest extends FormRequest
{
    public function authorize(): bool
    {
        return parent::user() instanceof User;
    }

    public function user($guard = null): User
    {
        $user = parent::user($guard);

        if (! $user instanceof User) {
            abort(403);
        }

        return $user;
    }
}

enum PostStatus: string
{
    case Draft = 'draft';
    case Published = 'published';
}

enum PostPriority: int
{
    case Low = 1;
    case High = 2;
}

class StorePostRequest extends FormRequest
{
    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'title' => ['required', 'string'],
            'body' => 'nullable|string',
            'age' => 'integer',
            'status' => ['required', Rule::enum(PostStatus::class)],
            'kind' => ['required', new Enum(PostStatus::class)],
            'priority' => ['required', Rule::enum(PostPriority::class)],
            'role' => ['required', Rule::in(['admin', 'user'])],
            'size' => 'integer|min:1|max:10',
            'color' => 'in:red,blue',
            'tags' => 'array',
            'tags.*' => 'string',
            'author.name' => 'required|string',
            'avatar' => 'image',
        ];
    }
}
