# JSON resources

## Converting a model to a resource

`Model::toResource()` resolves Laravel's `#[UseResource]` attribute, explicit
resource-class arguments, and conventional resource names:

```php
use Illuminate\Database\Eloquent\Attributes\UseResource;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Resources\Json\JsonResource;

#[UseResource(DepartmentResource::class)]
class Department extends Model {}

class DepartmentResource extends JsonResource {}

$department->toResource();                         // DepartmentResource
$department->toResource(OtherResource::class);     // OtherResource
```

Without an attribute, `App\Models\Department` resolves to
`App\Http\Resources\DepartmentResource`, or `App\Http\Resources\Department`
if the first class does not exist. Nested namespaces are preserved.
Discovery follows the installed Laravel version's namespace rules, including
its handling of repeated model names in nested namespaces.
Model unions and unions of resource-class strings are resolved member by
member, including a nullable class argument that enables default discovery.

Discovery uses static reflection, not model construction or application
callbacks. Concrete `UseResource` attributes and naming conventions are
resolved without assuming that a parent's or trait's declaration applies.
On Laravel versions that fall back to parent attributes, those unresolved
cases retain the declared return type. A custom `toResource()` keeps its
declared return type. Custom discovery hooks, overridden resource `make()`
methods, and unresolved classes fall back to the declared `toResource()`
return type rather than assuming they follow Laravel's default implementation.
This also applies to third-party traits with different attribute-inheritance
rules.

## Resource collections and pagination

`toResourceCollection()` supports `Illuminate\Support\Collection`, Eloquent
collections, and simple, length-aware, and cursor paginators. It retains the
collection's key type and the resource item type:

```php
/** @param \Illuminate\Support\Collection<int, Department> $departments */
function resources(\Illuminate\Support\Collection $departments): void
{
    $resources = $departments->toResourceCollection();
    // ResourceCollection<int, DepartmentResource>

    foreach ($resources as $resource) {
        // DepartmentResource
    }
}
```

Discovery follows Laravel's precedence: a concrete `#[UseResourceCollection]`
attribute, a concrete `#[UseResource]` attribute, conventional collection
classes, then conventional individual resources. Collection discovery uses
the model's naming convention, not its `toResource()` or `guessResource()`
override.

Empty inputs produce a plain `ResourceCollection`, even when a custom
collection is configured. Unless non-emptiness is known, the inferred wrapper
therefore remains `ResourceCollection<TKey, TResource>`, with its item type
retained. An empty collection has no items that contradict that type.

An explicit resource class bypasses discovery, including the empty-input
fallback:

```php
$departments->toResourceCollection(DepartmentResource::class);
// AnonymousResourceCollection<int, DepartmentResource>

DepartmentResource::collection($departments);
// AnonymousResourceCollection<int, DepartmentResource>
```

Before Laravel 13.40, automatic discovery inspects index `0`; use an explicit
resource class or reindex with `values()` when a non-empty collection has no
key `0`. Laravel 13.40 and later inspect the first iteration value instead.

Named arguments, unions of model or resource-class types, and custom
collection subclasses are supported. Unbounded or extensible resource-class
strings retain the declared fallback where subclasses could override the
factory. Custom `collection()` and `newCollection()` factories retain their
declared return types; custom collection discovery hooks are not executed.

The resource collection's `$collection` property retains its nullable
framework declaration, but its contents are typed:
`Collection<TKey, TResource>|null`. Existing unparameterized resource
collections remain valid because the generic parameters have defaults.
Custom collections can declare their item type explicitly:

```php
/** @extends \Illuminate\Http\Resources\Json\ResourceCollection<int, DepartmentResource> */
class Departments extends \Illuminate\Http\Resources\Json\ResourceCollection
{
    public $collects = DepartmentResource::class;
}
```

## Conditional callback parameters

Declare the resource's underlying model with `@mixin`, or with a typed
`$resource` property:

```php
/** @mixin Employee */
class EmployeeResource extends JsonResource
{
    public function toArray($request): array
    {
        return [
            'department' => $this->whenLoaded(
                'department',
                fn ($d) => $d->toResource(),
            ),
            'departments_count' => $this->whenCounted(
                'departments',
                fn ($c) => $c + 1,
            ),
        ];
    }
}
```

If `Employee::department()` is a relationship to `Department`, `$d` is
`Department`, not `Department|null`, and `$d->toResource()` is
`DepartmentResource`. A plural relationship passes its typed Eloquent
collection, including a custom model collection. Polymorphic and model unions
retain all possible types.

The following methods infer the first parameter of the **value callback**:

| Method | Callback parameter |
| --- | --- |
| `whenLoaded('department', ...)` | Related model or Eloquent collection, excluding `null` |
| `whenHas('nickname', ...)` | Model property type, including `null` if the property is nullable |
| `whenCounted('departments', ...)` | Count property type, normally `int<0, max>`, excluding `null` |
| `whenExistsLoaded('departments', ...)` | Declared existence property type, or `bool` for a known relationship, excluding `null` |
| `whenAggregated('departments', 'budget', 'avg', ...)` | Aggregate property type, excluding `null`, when that property is known |

Named arguments and unions of literal attribute names, relationship names,
columns, or aggregate names work too. Count, existence, and aggregate property
names follow Laravel's snake-case naming rules. An explicit model property
declaration takes precedence over the inferred count or existence type.

### Aggregate values

An aggregate is not assumed to be a PHP `float` or `int`: its representation
depends on the database driver and model casts. When its model property type
is unavailable, the callback parameter remains `mixed`. You can deliberately
declare the type your application guarantees:

```php
/** @property float|null $departments_avg_budget */
class Employee extends Model {}

/** @property Employee $resource */
class EmployeeResource extends JsonResource
{
    public function averageBudget(): mixed
    {
        return $this->whenAggregated(
            'departments',
            'budget',
            'avg',
            fn ($v) => round($v, 2),
        );
    }
}
```

Here `$v` is `float`. Laravel skips the value callback for a null aggregate;
`whenHas()`, by contrast, passes a nullable property's null value through.

### Limits

This support types callback parameters; it does not narrow the conditional
helpers' own return types or prove that a relationship or attribute was loaded.
Unknown models, names, properties, or any unresolved member of a union retain
the safe `mixed` fallback. Overridden conditional methods are not assumed to
have Laravel's callback semantics.

Default-value callbacks are unchanged: Laravel calls them without a value
argument. `when()`, `unless()`, `whenAppended()`, merge helpers, and
`whenPivotLoaded()` / `whenPivotLoadedAs()` also do not pass a model value into
their callbacks, so they are not given a relationship or attribute parameter
type by this extension.
