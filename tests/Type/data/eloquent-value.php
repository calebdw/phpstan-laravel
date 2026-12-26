<?php

namespace EloquentValue;

use App\User;
use App\UuidModel;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Support\Facades\DB;

use function PHPStan\Testing\assertType;

/**
 * @param HasMany<User, User> $users
 * @param HasMany<User, User>|HasMany<UuidModel, User> $relations
 * @param HasMany<User, User>|null $nullable
 * @param Builder<User>|HasMany<UuidModel, User> $receivers
 * @param 'name'|'id' $column
 */
function test(
    HasMany $users,
    HasMany $relations,
    HasMany|null $nullable,
    Builder|HasMany $receivers,
    string $column,
    string $unknown,
): void {
    assertType('int<0, max>|string|null', $relations->value('id'));
    assertType('int<0, max>|string', $relations->soleValue('id'));
    assertType('int<0, max>|string|null', $receivers->value('id'));
    assertType('int<0, max>|string', $receivers->valueOrFail('id'));
    assertType('int<0, max>|string|null', $users->value($column));
    assertType('string|null', $users->value(column: 'name'));
    assertType('string|null', $nullable?->value('name'));
    assertType('Illuminate\Support\Carbon|null', $users->soleValue('email_verified_at'));
    assertType('Illuminate\Support\Carbon|null', $users->valueOrFail('email_verified_at'));
    assertType('mixed', $users->value($unknown));
    assertType('mixed', $users->soleValue(DB::raw('id')));
    assertType('mixed', $users->valueOrFail(DB::raw('id')));
}

/** @extends HasMany<User, User> */
class ValueRelation extends HasMany
{
    public function value($column): int
    {
        return 42;
    }

    public function soleValue($column): false
    {
        return false;
    }

    public function valueOrFail($column): bool
    {
        return true;
    }
}

/**
 * @template TModel of Model
 * @extends Builder<TModel>
 */
class ValueBuilder extends Builder
{
    public function value($column): int
    {
        return 42;
    }
}

class CustomValueModel extends User
{
    /** @return ValueBuilder<static> */
    public function newEloquentBuilder($query): ValueBuilder
    {
        return new ValueBuilder($query);
    }
}

/**
 * @param HasOne<User, User>|ValueRelation $relations
 * @param Builder<User>|ValueRelation $receivers
 * @param ValueBuilder<User> $builder
 * @param HasMany<CustomValueModel, User> $customBuilderRelation
 */
function overrides(
    ValueRelation $relation,
    ValueBuilder $builder,
    HasOne|ValueRelation $relations,
    Builder|ValueRelation $receivers,
    HasMany $customBuilderRelation,
): void {
    assertType('int', $relation->value('name'));
    assertType('false', $relation->soleValue('name'));
    assertType('bool', $relation->valueOrFail('name'));
    assertType('int', $builder->value('name'));
    assertType('int|string|null', $relations->value('name'));
    assertType('int|string|null', $receivers->value('name'));
    assertType('int', $customBuilderRelation->value('name'));
}
