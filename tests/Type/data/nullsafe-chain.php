<?php

declare(strict_types=1);

namespace NullsafeChain;

use App\Account;
use App\Post;
use App\User;
use Illuminate\Auth\AuthManager;
use Illuminate\Database\Eloquent\Attributes\UseResource;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection as EloquentCollection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Session\SessionManager;
use Illuminate\Support\HigherOrderTapProxy;
use Illuminate\Support\ValidatedInput;
use Illuminate\Validation\Factory;

use function PHPStan\Testing\assertType;

final class DepartmentResource extends JsonResource
{
}

/** @property User $resource */
class UserResource extends JsonResource
{
    public UserResource $manager;

    public function test(?self $other): void
    {
        $other?->manager->whenHas('email', fn ($v) => assertType('string', $v));
    }
}

#[UseResource(DepartmentResource::class)]
class Department extends Model
{
}

class NameRequest extends FormRequest
{
    /** @return array<string, string> */
    public function rules(): array
    {
        return ['name' => 'required|string', 'nick' => 'string'];
    }
}

abstract class Holder
{
    public User $user;

    public User|Post $either;

    public Account $account;

    public Department $department;

    /** @var class-string<DepartmentResource> */
    public string $resourceClass;

    /** @var ValidatedInput<array{name: string, input: int|numeric-string}> */
    public ValidatedInput $validated;

    /** @var EloquentCollection<int, Department> */
    public EloquentCollection $departments;

    /** @var Builder<User> */
    public Builder $builder;

    /** @var HasMany<Account, User> */
    public HasMany $relation;

    /** @var LengthAwarePaginator<int, Account> */
    public LengthAwarePaginator $paginator;

    public NameRequest $request;

    public Factory $validation;

    public SessionManager $manager;

    /** @var HigherOrderTapProxy<User> */
    public HigherOrderTapProxy $tap;
}

function models(?Holder $x): void
{
    assertType('array{id: int<0, max>, email: string}|null', $x?->user->only(['id', 'email']));
    assertType('array{id: int<0, max>}|null', $x?->either->only('id'));
    assertType('string|null', $x?->user->getAttribute('email'));
    assertType('string|null', $x?->user->getOriginal('email'));
    assertType('int|null', $x?->user->getKey());
    assertType('int|null', $x?->either->getRouteKey());
    assertType('int<0, max>|null', $x?->either->toArray()['id'] ?? null);
    assertType("'users.id'|null", $x?->user->qualifyColumn('id'));
    assertType("'posts.id'|'users.id'|null", $x?->either->qualifyColumn('id'));
    assertType('NullsafeChain\DepartmentResource|null', $x?->department->toResource());
    assertType('Illuminate\Http\Resources\Json\ResourceCollection<int, NullsafeChain\DepartmentResource>|null', $x?->departments->toResourceCollection());
    assertType('App\User|null', $x?->user::factory()->create());
}

function staticCalls(?Holder $x): void
{
    assertType('App\User|null', $x?->user::find(1));
    assertType('Illuminate\Support\Collection<int, string>|null', $x?->user::pluck('email'));
    assertType('string|null', $x?->user::valueOrFail('email'));
    assertType('App\AccountCollection<int, App\Account>|null', $x?->account::all());
    assertType('Illuminate\Http\Resources\Json\AnonymousResourceCollection<int, NullsafeChain\DepartmentResource>|null', $x?->resourceClass::collection($x->departments));
}

/** @template T of User */
abstract class Repository
{
    /** @var class-string<T> */
    public string $model;

    /** @param self<T>|null $other */
    public function test(?self $other): void
    {
        assertType('T of App\User (class NullsafeChain\Repository, argument)|null', $other?->model::query()->first());
        assertType('T of App\User (class NullsafeChain\Repository, argument)|null', $other?->model::where('id', 1)->first());
        assertType('int<0, max>|null', $other?->model::max('id'));
    }
}

function guards(?AuthManager $auth): void
{
    assertType('App\Admin|null', $auth?->guard('admin')->user());
    assertType('App\Admin|null', $auth?->guard('admin')?->user());
}

/** @param Builder<User>|null $builder */
function queries(?Holder $x, ?Builder $builder): void
{
    assertType('Illuminate\Support\Collection<int, string>|null', $x?->builder->pluck('email'));
    assertType('Illuminate\Support\Collection<int, int<0, max>>|null', $x?->relation->pluck('id'));
    assertType('string|null', $x?->builder->valueOrFail('email'));
    assertType('int<0, max>|null', $x?->builder->max('id'));
    assertType("'users.id'|null", $x?->builder->qualifyColumn('id'));
    assertType('App\AccountCollection<int, App\Account>|null', $x?->paginator->getCollection());

    // An alias qualifies the column as `u.id`.
    assertType('string|null', $x?->builder->from('users as u')->qualifyColumn('id'));
    assertType('string|null', $builder?->from('users as u')->qualifyColumn('id'));
    assertType('string|null', $builder?->from('users as u')?->qualifyColumn('id'));
}

function requests(?Holder $x): void
{
    assertType('Illuminate\Support\ValidatedInput<array{name: string, nick?: string}>|null', $x?->request->safe());
    assertType('array{name: string}|null', $x?->request->safe(['name']));
    assertType('array{name: string, nick?: string}|null', $x?->request->validated());
    assertType('string|null', $x?->request->validated('name'));
    assertType('string|null', $x?->request->safe()->input('name'));
    assertType('string|null', $x?->request->safe()->name);
    assertType('string|null', $x?->request->safe()?->name);
    assertType('string|null', $x?->validated?->name);
    assertType('int|numeric-string|null', $x?->validated->input);
    assertType('array{nick?: string}|null', $x?->request->safe()->except(['name']));
    assertType('Illuminate\Validation\Validator<array{a: string}>|null', $x?->validation->make([], ['a' => 'required|string']));
}

function proxies(?Holder $x): void
{
    assertType('Illuminate\Session\Store|null', $x?->manager->driver());
    assertType('App\User|null', $x?->tap->save());
}
