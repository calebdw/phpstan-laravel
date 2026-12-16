# Form requests

`rules()` is parsed when it is a constant array of pipe-strings, arrays of
strings, `Rule::enum()` / `new Enum()`, `Rule::in()` / `in:`, the `File`,
`ImageFile` and `Dimensions` rule objects however they are built, and `min` /
`max` / `between` on integers. A chain such as `Rule::enum(…)->only(…)` is
read from its first call. The parser skips closures, `Rule::when()`, and
`$this->…` in the array.

Fields without a recognized type constraint are `mixed`, including fields
with only `required`, `exists`, `max`, custom rule objects, closures or
rules built at runtime. Add a type rule such as `string`, `integer` or
`array` to constrain the value. String-only rules such as `alpha`, `ascii`,
`lowercase`, `uppercase`, `hex_color`, `timezone`, `url`, `uuid` and `ulid`
also establish a string type. Key presence is inferred separately. A package
can add a [validation rule extension](validation-rule-extensions.md) that reads
its own rules.

Validation does not cast. `validated()` and `$request->title` are the values
as they arrived (forms are strings; JSON may already be `int`/`bool`). Use
`integer()`, `boolean()`, and `enum()` when you want a cast.

```php
class StorePostRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            'title' => ['required', 'string'],
            'body' => 'nullable|string',
            'age' => 'integer',
            'status' => ['required', Rule::enum(PostStatus::class)],
            'tags.*' => 'string',
            'author.name' => 'required|string',
        ];
    }
}

$post->validated();
// array{title: string, body?: string|null, age?: int|numeric-string, status: 'draft'|'published', tags?: array<int|string, string>, author: array{name: string}}

$post->safe();                   // ValidatedInput of that shape
$post->safe(['title', 'body']);  // array{title: string, body?: string|null}

$post->title;   // string
$post->integer('age');           // int
$post->enum('status', PostStatus::class); // PostStatus|null
```

The object from `safe()` reads with the types of that shape. A key that can be
missing is `null`, or the default you pass to `input()`:

```php
$safe = $post->safe();

$safe->title;                    // string
$safe['body'];                   // string|null
$safe->input('author.name');     // string
$safe->only(['title', 'body']);  // array{title: string, body?: string|null}
$safe->except('tags');           // the shape without tags
$safe->collect('tags');          // Collection<int|string, string>
```

A property that is not in `rules()` is reported as undefined. `only()` and
`except()` with a dotted key or a key that is not constant return `array`.
Magic property reads use the same dotted paths as `input()`, including
`$safe->{'author.name'}`. A field named `input` is also readable from outside
the object; accessible declared properties retain their own types.
Subclass overrides keep their declared return contracts, including when
array access delegates to an overridden `input()` method.

A key is required when its rules include `required`, `present`, `accepted`
or `declined`, without `sometimes` or an `exclude` rule. `validated()`
rebuilds an `array` parent with child rules from the children that exist,
so an optional child rule can leave the parent out. An application that
calls `Validator::includeUnvalidatedArrayKeys()` keeps such a parent
whole, and is read from the booted container.

A key can be a string, a constant such as `self::TITLE`, the `value` of an
enum case, or another expression with a known constant type. Concatenations
and finite key alternatives, such as `'title'|'note'`, are also read; alternative
keys are optional. Literal array spreads are expanded, and `...parent::rules()`
is read when the parent's `rules()` has one `return`, with an array literal.
An opaque key or spread leaves the shape open: the keys that can be read keep
their types, and `...` stands for the keys that cannot. Without any key that
can be read, there is no shape.

```php
return [
    ...$this->profileRules(),
    self::TITLE => 'required|string',
];
// array{title: string, ...<string, mixed>}
```

A wildcard keeps whatever keys were submitted, because Laravel does not
reindex them: `tags.*` is `array<int|string, string>` rather than a list.
Laravel's own `list` rule on the parent narrows it back to one, unless
`validated()` can leave an item out, such as an item whose child rules are
all optional. A dotted segment that is numeric is an integer key, the way
PHP casts it, so `items.0.id` is `array{items: array{0: array{id: …}}}`.

With `array|in:admin,editor`, the allowed values constrain the array's items.
Laravel compares string representations without converting the returned values,
so `array|in:1,2` infers `1|2|'1'|'2'|float|true` items. Integers
remain literal; floats stay broad because distinct floats can stringify to
the same allowed value, depending on PHP's precision setting. This inference
targets scalar input and deliberately excludes Stringable objects and resources
that standalone validators can also accept. Only unresolved choices fall back
to `mixed`. The rule preserves array structure; a list requires the `list` rule.

A ternary, around a field's rules or around one rule among them, is read
on both branches and unioned; the condition is not evaluated, so it can be
anything. The field is required only when every branch requires it, and a
branch that `exclude`s it contributes no type but leaves the key optional.

```php
'discount' => $condition
    ? ['nullable', 'numeric']
    : ['exclude'],
// discount?: float|int|numeric-string|null
```

When `rules()` has more than one `return`, each one is its own shape and the
result is their union, so a key is required only when every `return`
requires it. A `return` that is not an array literal, such as
`return $rules`, can hold any key, so the request then has no shape.

```php
if ($this->isMethod('PATCH')) {
    return ['title' => 'string'];
}

return ['title' => ['required', 'string']];
// array{title?: string}
```

`$request->foo` is typed like `validated()['foo']` for keys in `rules()`.
Runtime `__get` reads `all()` (unvalidated input and route params too); the
type is the useful shape, not that bag.

Inline `$request->validate($rules)` on `Illuminate\Http\Request` uses the
same rule parser. The return value is the shape; after the call,
`$request->title` is too.

```php
$data = $request->validate([
    'title' => ['required', 'string'],
    'age' => 'integer',
]);
// array{title: string, age?: int|numeric-string}

$request->title; // string
```

After several calls on the same request, `$request` has the keys of all of
them. A key that is in more than one call fits the rules of each call. When
no value can fit them all, for example after `$request->merge()`, the last
call decides the type.

A field with the name of a public property of the request class, such as
`query`, `files` or `headers`, does not change the type of that property.
`$request->query` is always the `InputBag`, so read the field from the
returned array: `$data['query']`.

Protected and private instance properties also keep their declared types when
the calling scope can read them. Otherwise PHP calls `__get()` and reads the
input, so validation narrows that access. Static properties do not prevent
these instance accesses from reading the input.

`validate($rules)` on a [Laravel MCP][mcp] `Laravel\Mcp\Request` returns the
same shape. That request has no magic properties, so only the returned array
is typed.

```php
public function handle(Request $request): Response
{
    $data = $request->validate(['title' => 'required|string']);
    // array{title: string}
}
```

<!-- links -->
[mcp]: https://laravel.com/docs/mcp
