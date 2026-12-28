<?php

declare(strict_types=1);

namespace McpRequestValidate;

use Illuminate\Validation\Rule;
use Laravel\Mcp\Request;

use function PHPStan\Testing\assertType;

enum PostStatus: string
{
    case Draft = 'draft';
    case Published = 'published';
}

function test(Request $request): void
{
    $data = $request->validate([
        'title' => ['required', 'string'],
        'body' => 'nullable|string',
        'age' => 'integer',
        'status' => ['required', Rule::enum(PostStatus::class)],
        'tags' => 'array',
        'tags.*' => 'string',
        'author.name' => 'required|string',
    ]);

    assertType('array{title: string, body?: string|null, age?: int|numeric-string, status: \'draft\'|\'published\', tags?: array<int|string, string>, author: array{name: string}}', $data);
}

function testMessagesAndAttributes(Request $request): void
{
    $data = $request->validate(
        ['title' => 'required|string'],
        ['title.required' => 'A title is required.'],
        ['title' => 'post title'],
    );

    assertType('array{title: string}', $data);
}

function testNamedRules(Request $request): void
{
    assertType('array{title: string}', $request->validate(rules: ['title' => 'required|string']));
}

/** @param array<string, mixed> $rules */
function testUnknownRules(Request $request, array $rules): void
{
    assertType('array<string, mixed>', $request->validate($rules));
}

function testOwnRequest(OwnRequest $request): void
{
    assertType('array{title: string}', $request->validate(['title' => 'required|string']));
}

class OwnRequest extends Request
{
}

class WrappedRequest extends Request
{
    /** @return array{data: array<string, mixed>} */
    public function validate(array $rules, array $messages = [], array $attributes = []): array
    {
        return ['data' => parent::validate($rules, $messages, $attributes)];
    }
}

function testOverride(WrappedRequest $request): void
{
    assertType('array{data: array<string, mixed>}', $request->validate(['title' => 'required|string']));
}
