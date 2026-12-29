# Model properties

Your migrations and schema dumps are scanned to work out each table's columns,
which is how the magic properties on an Eloquent model get their types. Columns
are tracked per connection, so a model on a second connection resolves against
that connection's tables.

```php
$user->email;      // string
$user->emial;      // Access to an undefined property App\User::$emial
```

A nullable column produces a nullable type, and a date column resolves to
whichever Carbon class your application is configured to use. By default, a
nullable `created_at` is `Illuminate\Support\Carbon|null`. The `date` and
`datetime` casts use that same class; explicit `immutable_date` and
`immutable_datetime` casts resolve to `Carbon\CarbonImmutable`.

The rest of a model's metadata---casts, appends, dates, key type, incrementing,
fillable, table name---is read from an instantiated model rather than from the
class, so Laravel's own boot sequence runs and anything a trait contributes is
visible. A cast registered by a trait in a third-party package is understood for
the same reason `HasUlids` is.

## Reading attributes by name

`getAttribute()` with a constant string key uses the same type as the
corresponding magic property, including casts, accessors, property annotations
and relationships:

```php
$user->getAttribute('email');      // string
$user->getAttribute('created_at'); // Illuminate\Support\Carbon|null
$user->getAttribute('blocked');    // bool
```

Unions of known keys and model types combine their results. Unknown keys,
including a union containing an unknown key, remain `mixed`. Custom
`getAttribute()` overrides keep their declared return types.

`getOriginal()` with a constant string key also runs the original value through
casts and accessors, so it uses the same type. `getRawOriginal()` returns the
original value as it is. After a fetch that is the column value, so it uses the
column type from the schema, without casts or accessors:

```php
$user->getOriginal('created_at');    // Illuminate\Support\Carbon|null
$user->getRawOriginal('created_at'); // string|null
$user->getOriginal('meta');          // array
$user->getRawOriginal('meta');       // string
```

A save copies the attributes into the original values, so after a save they
hold what was assigned. A date, JSON, encrypted, hashed or enum cast converts an
assigned value before it is stored, so the column type holds there. A class cast
stores what its `set()` returns, so `getRawOriginal()` adds the declared return
type of `set()` to the column type, and remains `mixed` when `set()` declares no
type or can return an array. The supported framework `As*` casts add
`string|null`, since their setters encode values rather than necessarily
preserving the database column type. A primitive cast such as `int` or `boolean`, a
`timestamp` cast, a custom date format and a set mutator store the value as it
was assigned, so `getRawOriginal()` remains `mixed` for those columns. This includes an
incrementing key, which Laravel casts to `int`.

A default argument is added to the type: the original values miss a column
that was not selected, and a new model holds only its default attributes.
`getRawOriginal()` returns the default as it is. `getOriginal()` runs the
default through the cast or accessor of the key. Scalar casts contribute their
converted default type, while accessors keep their declared readable type.
More complex casts remain `mixed` when the transformed default cannot be
inferred safely: for example, an `array` cast decodes the default `'123'`
to the integer `123`, not an array.
Relationships, unknown keys and, for `getRawOriginal()`, columns that are not in
the schema remain `mixed`. Without a key, both methods remain
`array<string, mixed>`.

`getAttributes()` remains `array<string, mixed>`: it returns the current raw
storage, not the values produced by getters. Primitive casts do not necessarily
convert assigned values before storage, so even a known integer column can
contain a numeric string in memory. Accessors and relationships are not added,
and hidden attributes are not removed.

## Model and route keys

`getKey()` resolves to the model's configured integer or string key type.
`getRouteKey()` uses the same type by default, or the selected attribute's
type when `getRouteKeyName()` names another attribute. Laravel 13's
`#[RouteKey]` attribute is supported too.

Both inferred types include null because a new model's attribute may be
unset. Custom `getKey()` and `getRouteKey()` overrides keep their declared
return types, including overrides supplied by traits. When the route key
cannot be determined during analysis, its type remains `mixed`.

## Date factory types

The date class configured during [application boot](booting.md) also determines
the return types of `now()`, `today()`, the `Date` facade's supported factory
methods, and these framework methods:

- `date()` on requests, validated input, fluent objects, URI query strings and
  component attribute bags
- `Model::freshTimestamp()`, `Model::asDate()` and `Model::asDateTime()`
- `Stringable::toDate()` and scheduled events' `nextRunDate()`

For example, configuring `Date::use(CarbonImmutable::class)` in a service
provider makes `$request->date('starts_at')` return `CarbonImmutable|null` and
`$user->freshTimestamp()` return `CarbonImmutable`. Nullable returns stay
nullable, and subclass overrides keep their declared return types.

This uses the bootstrapped date factory, not `Date::use()` calls within the
code being analysed.

## Laravel IDE Helper

phpstan-laravel already derives model properties from your schema, casts and
accessors. Do not use [Laravel IDE Helper][ide-helper] to write generated
`@property` annotations onto your models, such as with
`ide-helper:models --write`. An explicit property annotation takes precedence
over the extension's inference, even when it was generated rather than written
by hand. The extension cannot distinguish between the two or know which parts
of the declared type were intended to override Laravel.

You can still use IDE Helper for facade completion and PhpStorm metadata with
`ide-helper:generate` and `ide-helper:meta`. If you generate model metadata with
`ide-helper:models --nowrite`, keep `_ide_helper_models.php` available to your
IDE but outside PHPStan's analysed paths, bootstrap files and autoloading. Avoid
`--write-mixin` as well when its generated model helper is visible to PHPStan,
because properties supplied through a mixin are also treated as explicit
overrides.

Add model `@property` annotations only where you deliberately want to replace
the inferred type, for example when a model is backed by a view or external
table the schema scanner cannot see.

Where migrations live somewhere unconventional, or a table is built in a way the
scanner cannot follow, point the
[path options](../reference/configuration.md#migrationdirectories) at the right
directories. Enabling
[`modelPropertyType`](../reference/configuration.md#modelpropertytype) then
checks property *names* passed to methods, catching typos in things like
`User::create([...])`.

## Migration syntax

Migration callbacks can be closures or arrow functions, including nested
`$table->after()` callbacks. Literal `CREATE TABLE` SQL passed to
`DB::statement()` or `DB::unprepared()` is also scanned:

```php
DB::statement('CREATE TABLE labels (id BIGINT NOT NULL, name VARCHAR(80));');
DB::connection('reporting')->unprepared('CREATE TABLE totals (amount DECIMAL(10, 2));');
```

SQL tables stay on their migration or explicitly selected connection. The
configured [`sqlParser`](../reference/configuration.md#sqlparser) driver is
used; `auto` selects the PostgreSQL parser for a `pgsql` connection. Install
the corresponding optional parser package when using SQL migrations. Dynamic
SQL, statements the parser cannot understand, and statements reached when no
parser is installed are skipped rather than failing analysis.

## Checking column names

Resolving the columns tells you the *type* of `$user->email`. Turning on
`modelPropertyType` also checks the column *names* you pass to methods, so a
typo is caught where it is written:

```neon
parameters:
    laravel:
        modelPropertyType: true
```

```php
User::create([
    'name' => 'John Doe',
    'emaiil' => 'john@example.test',
]);
// Property 'emaiil' does not exist in App\User model.
```

Laravel's own methods that expect a column are annotated for you, so this
applies across the query builder, relations and mass assignment without any
work. You can annotate your own the same way:

```php
/** @param model-property<\App\User> $column */
function sortBy(string $column): void
{
    // ...
}

sortBy('emaiil');  // Property 'emaiil' does not exist in App\User model.
```

`qualifyColumn('*')` and `qualifyColumns(['id', '*'])` accept the wildcard
on Eloquent builders and relations, allowing selections such as `users.*`.
Other column names are still checked, even alongside `'*'`.

A JSON path such as `meta->notifications->email` is checked by its column,
`meta`. The keys after it are not checked, and neither is whether the method
supports a path. `where()`, `update()` and `fill()` do, but `value()` on an
Eloquent builder returns null for one.

It is a type rather than a rule, which is why it has no `laravel.` identifier:
the option activates [`model-property`](custom-types.md), and PHPStan's ordinary
argument checks do the reporting, under identifiers like `argument.type`.

How accurate it is depends on how completely your columns resolved. Where
migrations or schema dumps are missing, or a table is built in a way the scanner
cannot follow, the gap surfaces as a false positive rather than as silence,
which is why it is off by default. Confirm `$user->email` already resolves, and
point [`migrationDirectories`](../reference/configuration.md#migrationdirectories)
and [`schemaDirectories`](../reference/configuration.md#schemadirectories) at the
right places, before turning it on.

## Reading a subset of attributes

`only` builds a shape out of the attributes you name, resolved exactly the way
`$user->email` is. Columns, casts, both accessor styles and `@property`
annotations all carry their types through it:

```php
$user->only('name', 'email');                   // array{name: string, email: string}
$user->only(['blocked']);                       // array{blocked: bool}
$user->only(['only_available_with_accessor']);  // array{only_available_with_accessor: string}
```

An attribute the model does not have comes back as null rather than being
dropped, which is what `getAttribute()` does at runtime:

```php
$user->only(['name', 'nope']);  // array{name: string, nope: null}
```

A key that is not known while analysing leaves no shape to build, so the result
widens:

```php
$user->only(['name', $key]);  // array<string, mixed>
```

!!! warning "No dot notation"

    `getAttribute()` does not split on dots, so a dotted key is looked up whole
    and misses:

    ```php
    $user->only(['meta.a']);  // array{'meta.a': null}
    ```

    That is what the framework returns at runtime.
    [`Arr::only`](collections.md#only) has the same limitation, for its own
    reasons.

## Serialization

`toArray()` and `attributesToArray()` are a shape of the model's columns and
appends, minus `$hidden` and respecting `$visible`. Dates, enums, Arrayables,
and class-cast `serialize()` hooks are applied. Extra keys from partial
selects, aggregates, and loaded relations stay available as `string` → `mixed`.

```php
$post->toArray();
// array{id?: int, title?: string, published_at?: string|null, ...<string, mixed>}
```

A model that overrides `toArray`, `attributesToArray`, `getAppends`,
`getHidden`, or `getVisible` is left as `array<string, mixed>`.

## Accessors and mutators

Both styles are recognized. An [`Attribute`][attributes] accessor must be a
`protected` method annotated with the `Attribute` generic types: the first is
the getter's return type, the second the setter's argument type.

#### Examples

```php
<?php
/** @return Attribute<string[], string[]> */
protected function scopes(): Attribute
{
    return Attribute::make(
        get: fn (?string $value) => is_null($value) ? [] : explode(' ', $value),
        set: function(array $value) {
            $set = array_unique($value);
            sort($set);
            return ['scopes' => implode(' ', $set)];
        }
    );
}
```

```php
<?php
/** @return Attribute<bool, never> */
protected function isTrue(): Attribute
{
    return Attribute::make(
        get: fn (?string $value): bool => $value === null,
    );
}
```

`Attribute::get()` leaves `TSet` as `never`, and `Attribute::set()` leaves
`TGet` as `never`. That describes the hooks, not the model property. A
database-backed attribute is still readable or writable through the column:
a get-only accessor on a string column reads as `TGet` and accepts `string`
on write. A computed property with no column stays `never` on the missing
side.

The older `getFooAttribute()` style is supported as well, and its return type is
used directly. It is still found when a method of the same camel case name
exists alongside it:

```php
<?php
public function getFullNameAttribute(): string
{
    return $this->first_name . ' ' . $this->last_name;
}
```

[attributes]: https://laravel.com/docs/eloquent-mutators#accessors-and-mutators
[ide-helper]: https://github.com/barryvdh/laravel-ide-helper#automatic-phpdocs-for-models
