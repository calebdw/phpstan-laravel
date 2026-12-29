<?php

declare(strict_types=1);

namespace ValidatedInputTypes;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\ValidatedInput;

use function PHPStan\Testing\assertType;

/** @param 'nick'|'title' $either */
function reads(StorePost $post, string $either, string $unknown): void
{
    $safe = $post->safe();

    assertType('string', $safe->title);
    assertType('string|null', $safe->nick);
    assertType('array{name: string}', $safe->author);
    assertType('*ERROR*', $safe->nope);

    assertType('string', $safe['title']);
    assertType('string|null', $safe['nick']);
    assertType('string', $safe['author.name']);
    assertType('null', $safe['nope']);

    assertType('string', $safe->input('title'));
    assertType('5|string', $safe->input('nick', 5));
    assertType('string', $safe->input('author.name'));
    assertType('list<string>|null', $safe->input('tags.*'));
    assertType('string|null', $safe->input($either));
    assertType('mixed', $safe->input($unknown));
    assertType('array{title: string, nick?: string, author: array{name: string}, tags?: array<int|string, string>}', $safe->input());
}

/**
 * @param 'nick'|'title' $either
 * @param array{'title'}|array{'nick'} $alternatives
 * @param list<string> $unknown
 */
function subsets(StorePost $post, string $either, array $alternatives, array $unknown): void
{
    $safe = $post->safe();

    assertType('array{title: string, nick?: string}', $safe->only(['title', 'nick']));
    assertType('array{title: string, nick?: string}', $safe->only('title', 'nick'));
    assertType('array{title: string}', $safe->only(['title', 'nope']));
    assertType('array{nick?: string}|array{title: string}', $safe->only($alternatives));
    assertType('array{}', $safe->only([]));
    assertType('array', $safe->only(['author.name']));
    assertType('array', $safe->only([$either]));
    assertType('array', $safe->only($unknown));
    assertType('array', $safe->only(...$unknown));

    assertType('array{nick?: string, author: array{name: string}}', $safe->except(['title', 'tags']));
    assertType('array{author: array{name: string}, tags?: array<int|string, string>}', $safe->except('title', 'nick'));
    assertType('array{title: string, nick?: string, author: array{name: string}, tags?: array<int|string, string>}', $safe->except('nope'));
    assertType('array', $safe->except(['author.name']));
    assertType('array', $safe->except($unknown));
}

/** @param 'tags'|array{'title'} $either */
function collections(StorePost $post, string|array $either): void
{
    $safe = $post->safe();

    assertType('Illuminate\Support\Collection<string, array<int|string, string>|string>', $safe->collect());
    assertType('Illuminate\Support\Collection<int|string, string>', $safe->collect('tags'));
    assertType('Illuminate\Support\Collection<string, string>', $safe->collect(['title', 'nick']));
    assertType('Illuminate\Support\Collection', $safe->collect(['author.name']));
    assertType('Illuminate\Support\Collection', $safe->collect($either));
}

function merged(StorePost $post): void
{
    $merged = $post->safe()->merge(['title' => 5, 'extra' => true]);

    assertType('Illuminate\Support\ValidatedInput<array{title: 5, nick?: string, author: array{name: string}, tags?: array<int|string, string>, extra: true}>', $merged);
    assertType('5', $merged->title);
    assertType('true', $merged->extra);
}

function unions(StorePost|StoreComment $request): void
{
    $safe = $request->safe();

    assertType('string|null', $safe->title);
    assertType('int|numeric-string|null', $safe['count']);
    assertType('array{title?: string}', $safe->only('title'));
}

/** Without a known shape every key can exist. */
function unknownShapes(FormRequest $request, ValidatedInput $input, CustomInput $custom, OpenRequest $open): void
{
    assertType('mixed', $request->safe()->title);
    assertType('mixed', $request->safe()['title']);
    assertType('array', $request->safe()->only('title'));
    assertType('array', $request->safe()->except('title'));
    assertType('Illuminate\Support\Collection', $request->safe()->collect());
    assertType('mixed', $request->safe()->merge(['title' => 'x'])->title);
    assertType('mixed', $input->title);
    assertType('mixed', $custom->title);
    assertType('ValidatedInputTypes\CustomInput', $custom->merge(['title' => 'x']));

    assertType('int|numeric-string', $open->safe()->count);
    assertType('mixed', $open->safe()->title);
    assertType('array{count: int|numeric-string, title?: mixed}', $open->safe()->only('count', 'title'));
}

function fromValidator(): void
{
    assertType('string', Validator::make([], ['title' => 'required|string'])->safe()->title);
}

class CustomInput extends ValidatedInput
{
}

class StorePost extends FormRequest
{
    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'title' => ['required', 'string'],
            'nick' => ['string'],
            'author.name' => 'required|string',
            'tags' => 'array',
            'tags.*' => 'string',
        ];
    }
}

class StoreComment extends FormRequest
{
    /** @return array<string, mixed> */
    public function rules(): array
    {
        return ['count' => 'required|integer'];
    }
}

class OpenRequest extends FormRequest
{
    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [...$this->shared(), 'count' => 'required|integer'];
    }

    /** @return array<string, mixed> */
    private function shared(): array
    {
        return [];
    }
}
