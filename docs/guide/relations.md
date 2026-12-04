# Relations

Relationship types are read from the relation method's declared return type, so
that type has to carry its generic parameters. The class the relation points at
is taken from there rather than from the `hasMany(Post::class)` argument, which
means an undocumented relation resolves to the base relation class and the
related model is lost. Relation query callbacks and `builder-of` paths then use
`Builder<Model>` rather than assuming the relation still targets the declaring
model.

```php
/** @return BelongsTo<User, $this> */
public function user(): BelongsTo
{
    return $this->belongsTo(User::class);
}

/** @return HasMany<Post, $this> */
public function posts(): HasMany
{
    return $this->hasMany(Post::class);
}
```

`whereHas`, `whereRelation`, and the morph variants type the query callback as
the related model's builder, including custom builders. `withWhereHas` and
`with()` include the relation object as well, and each closure in a builder
`with()` array receives the relation its key names
([`eager-load-of`](custom-types.md#eager-load-of)). See
[`builder-of`](custom-types.md#builder-of) for the `builder-of<User, 'posts'>`
phpdoc form.

## Dynamically registered relations

Relations registered with `Model::resolveRelationUsing()` during application
boot are recognized automatically:

```php
User::resolveRelationUsing('registeredPosts', fn ($u) => $u->hasMany(Post::class));

$user->registeredPosts(); // HasMany<Post, User>
$user->registeredPosts;   // Collection<int, Post>
```

The closure body provides the relation type, and an untyped first parameter
receives the model's type. Parent registrations are inherited; a child's
registration takes precedence. Native model methods win over registrations,
which in turn win over forwarded builder methods. Custom related collections,
relation counts and query callbacks retain their normal inference.

Captured or unavailable closure bodies fall back to reflected return types,
which can be `mixed`. Registrations made only in the analysed code, after
application boot, are not discovered. Resolver files are tracked for cache
invalidation; adding a registration in a file that previously defined none for
that model may require clearing the result cache.

## Column values

`value()`, `soleValue()` and `valueOrFail()` infer the column type from the
related model, just as they do on its Eloquent builder:

```php
$user->roles()->value('name');       // string|null
$user->roles()->soleValue('name');   // string
$user->roles()->valueOrFail('name'); // string
```

`value()` adds null for a missing row. The other methods throw for a missing
row, but still return null when the selected attribute itself is nullable.
Non-constant column names and raw expressions remain `mixed`. Overrides on
custom builders or relations retain their declared return types.

## Default models

`BelongsTo`, `HasOne`, `MorphOne`, and `MorphTo` accept an optional third
template for the relationship result. It defaults to the related model
or `null`, so existing two-argument annotations remain valid.
`HasOneThrough` uses its fourth template for the result.

Declare a non-null result when the relationship supplies a default model:

```php
/** @return BelongsTo<User, $this, User> */
public function user(): BelongsTo
{
    return $this->belongsTo(User::class)->withDefault();
}
```

Both `$post->user` and `$post->user()->getResults()` now have type `User`.
`withDefault()` also updates an existing relation variable's result type.
Passing `false` or an empty array disables the default and restores the nullable
result. Unknown booleans and possibly empty arrays remain conservative.

This changes the relationship result, not arbitrary query results:
`$post->user()->first()` can still return `null`.

## Pivot accessors

`BelongsToMany` and `MorphToMany` results carry their pivot model, including a
custom accessor named with `as()`. Declare the pivot class and accessor as the
third and fourth relation templates:

```php
/** @return BelongsToMany<Podcast, $this, Subscription, 'subscription'> */
public function podcasts(): BelongsToMany
{
    return $this->belongsToMany(Podcast::class)
        ->using(Subscription::class)
        ->as('subscription');
}

$member->podcasts()->firstOrFail()->subscription;
$member->podcasts->firstOrFail()->subscription;
```

Both accessor expressions have type `Subscription`. The pivot shape is
preserved in collection results, including custom model
collections, as well as paginated and lazy results. Collection value templates
are invariant: a collection of `Podcast&object{subscription: Subscription}`
is not interchangeable with a collection declared as just `Podcast`.

If the accessor is an unknown string or a union of names, no single pivot
property is guaranteed.
