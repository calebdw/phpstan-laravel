<?php

declare(strict_types=1);

namespace RequestValidate;

use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Enum;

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
        'kind' => ['required', new Enum(PostStatus::class)],
        'role' => ['required', Rule::in(['admin', 'user'])],
        'size' => 'integer|min:1|max:10',
        'color' => 'in:red,blue',
        'tags' => 'array',
        'tags.*' => 'string',
        'author.name' => 'required|string',
        'avatar' => 'image',
    ]);

    assertType('array{title: string, body?: string|null, age?: int|numeric-string, status: \'draft\'|\'published\', kind: \'draft\'|\'published\', role: \'admin\'|\'user\', size?: int<1, 10>|numeric-string, color?: \'blue\'|\'red\', tags?: array<int|string, string>, author: array{name: string}, avatar?: Illuminate\Http\UploadedFile}', $data);
    assertType('string', $request->title);
    assertType('string|null', $request->body);
    assertType('int|numeric-string', $request->age);
    assertType("'draft'|'published'", $request->status);
    assertType("'admin'|'user'", $request->role);
    assertType('array{name: string}', $request->author);
    assertType('App\Admin|App\User|null', $request->user());
    assertType('Symfony\Component\HttpFoundation\HeaderBag', $request->headers);
}

function testValidateWithBag(Request $request): void
{
    $data = $request->validateWithBag('post', [
        'title' => ['required', 'string'],
        'age' => 'integer',
    ]);

    assertType('array{title: string, age?: int|numeric-string}', $data);
    assertType('string', $request->title);
}

function testStatement(Request $request): void
{
    $request->validate([
        'title' => ['required', 'string'],
    ]);

    assertType('string', $request->title);
}

function testNumericNestedKeys(Request $request): void
{
    $data = $request->validate([
        'weekly_rates.1' => 'required|string',
        'weekly_rates.2' => 'nullable|string',
    ]);

    assertType('array{weekly_rates: array{1: string, 2?: string|null}}', $data);
}

function testSeveralCalls(Request $request): void
{
    if ($request->user() === null) {
        return;
    }

    $request->validate(['title' => 'required|string']);
    $request->validate(['age' => 'required|integer']);
    $data = $request->validateWithBag('post', ['body' => 'nullable|string']);

    assertType('Illuminate\Http\Request&object{title: string, age: int|numeric-string, body: string|null}', $request);
    assertType('array{body?: string|null}', $data);
    assertType('string', $request->title);
    assertType('App\Admin|App\User', $request->user());
}

function testSeveralCallsWithTheSameKey(Request $request): void
{
    $request->validate(['status' => 'required|in:draft,published', 'age' => 'nullable|integer']);
    $request->validate(['status' => 'required', 'age' => 'required|string']);

    assertType("'draft'|'published'", $request->status);
    assertType('numeric-string', $request->age);
}

/** No value fits the rules of both calls, so the last call decides. */
function testSeveralCallsThatExcludeEachOther(Request $request): void
{
    $request->validate(['tags' => 'required|string', 'author.name' => 'required|string', 'title' => 'required|string']);
    $request->merge(['tags' => explode(',', $request->tags)]);
    $request->validate(['tags' => 'required|array', 'author.age' => 'required|integer']);

    assertType('array<int|string, mixed>', $request->tags);
    assertType('array{age: int|numeric-string}', $request->author);
    assertType('string', $request->title);
}

function testCallsInBranches(Request $request, bool $post): void
{
    if ($post) {
        $request->validate(['title' => 'required|string']);
    } else {
        $request->validate(['name' => 'required|string']);
    }

    $request->validate(['age' => 'required|integer']);

    assertType('(Illuminate\Http\Request&object{name: string, age: int|numeric-string})|(Illuminate\Http\Request&object{title: string, age: int|numeric-string})', $request);
}

/** @param Request&object{page?: int, title: string} $request */
function testDeclaredObjectShape(Request $request): void
{
    $request->validate(['title' => 'required|in:a,b']);

    assertType("Illuminate\Http\Request&object{page?: int, title: 'a'|'b'}", $request);
}

/** Laravel returns the declared property and not the input. */
function testFieldsWithTheNameOfADeclaredProperty(Request $request): void
{
    $data = $request->validate([
        'attributes' => 'required|string',
        'cookies' => 'required|string',
        'files' => 'required|array',
        'headers' => 'required|string',
        'query' => 'required|string',
        'request' => 'required|string',
        'server' => 'required|string',
    ]);

    assertType('array{attributes: string, cookies: string, files: array<int|string, mixed>, headers: string, query: string, request: string, server: string}', $data);
    assertType('Illuminate\Http\Request', $request);
    assertType('Symfony\Component\HttpFoundation\FileBag', $request->files);
    assertType('Symfony\Component\HttpFoundation\InputBag<string>', $request->query);
    assertType('Symfony\Component\HttpFoundation\HeaderBag', $request->headers);

    $request->validate(['query' => 'required|string', 'content' => 'required|string', 'title' => 'required|string']);

    assertType('Illuminate\Http\Request&object{content: string, title: string}', $request);
}

function testDeclaredPropertyOfAnOwnRequest(OwnRequest $request): void
{
    $request->validate(['step' => 'required|string', 'title' => 'required|string', 'token' => 'required|string']);

    assertType('object{title: string, token: string}&RequestValidate\OwnRequest', $request);
    assertType('int', $request->step);
}

class OwnRequest extends Request
{
    public int $step = 1;

    protected int $token = 1;

    public function testDeclaredPropertyInsideTheClass(): void
    {
        $this->validate(['title' => 'required|string', 'token' => 'required|string']);

        assertType('$this(RequestValidate\OwnRequest)&object{title: string}', $this);
        assertType('int', $this->token);
    }
}

final class Controller
{
    public function __construct(private Request $request)
    {
    }

    public function store(): void
    {
        $this->request->validate(['title' => 'required|string']);
        $this->request->validate(['age' => 'required|integer']);

        assertType('string', $this->request->title);
        assertType('int|numeric-string', $this->request->age);
    }
}

class ScopedPropertiesRequest extends Request
{
    private int $secret = 1;

    public static int $shared = 1;

    public function testInsideTheClass(): void
    {
        $this->validate(['secret' => 'required|string', 'method' => 'required|integer', 'title' => 'required|string']);

        assertType('int', $this->secret);
        assertType('string|null', $this->method);
        assertType('string', $this->title);
    }
}

function testPropertiesOutsideTheClass(ScopedPropertiesRequest $request): void
{
    $data = $request->validateWithBag('input', [
        'secret' => 'required|string',
        'method' => 'required|integer',
        'shared' => 'required|string',
    ]);

    assertType('array{secret: string, method: int|numeric-string, shared: string}', $data);
    assertType('string', $request->secret);
    assertType('int|numeric-string', $request->method);
    assertType('string', $request->shared);
}
