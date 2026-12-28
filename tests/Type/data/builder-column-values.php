<?php

declare(strict_types=1);

namespace BuilderColumnValues;

use App\Account;
use App\Address;
use App\GenericRouteKeyModel;
use App\RawPluckModel;
use App\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Collection;

use function PHPStan\Testing\assertType;

/** @extends Builder<ColumnModel> */
class ColumnBuilder extends Builder
{
}

/**
 * @property string $name
 * @property int $code
 * @property string|null $nickname
 */
class ColumnModel extends Model
{
    /** @return ColumnBuilder */
    public function newEloquentBuilder($query): ColumnBuilder
    {
        return new ColumnBuilder($query);
    }
}

/** @extends Builder<OverrideModel> */
class OverrideBuilder extends Builder
{
    /** @return Collection<int, int> */
    public function pluck($column, $key = null): Collection
    {
        return new Collection([42]);
    }

    public function value($column): bool
    {
        return false;
    }
}

/** @property string $name */
class OverrideModel extends Model
{
    /** @return OverrideBuilder */
    public function newEloquentBuilder($query): OverrideBuilder
    {
        return new OverrideBuilder($query);
    }

    /** @return HasMany<OverrideModel, $this> */
    public function children(): HasMany
    {
        return $this->hasMany(self::class);
    }
}

/**
 * @param Builder<User> $users
 * @param Builder<RawPluckModel> $castUsers
 * @param Builder<Address> $addresses
 * @param Builder<User|Account> $models
 * @param Builder<User|GenericRouteKeyModel<int|string>> $unknownSchema
 * @param 'id'|'int' $integers
 * @param 'id'|null $optional
 * @param 'id'|'unknown_column' $partlyUnknown
 */
function rawKeys(Builder $users, Builder $castUsers, Builder $addresses, Builder $models, Builder $unknownSchema, string $integers, string|null $optional, string $partlyUnknown, string $unknown): void
{
    assertType('Illuminate\Support\Collection<int, string>', $users->pluck('name', 'id'));
    assertType('Illuminate\Support\Collection<int, string>', $users->pluck(key: 'users.id', column: 'name'));
    assertType('Illuminate\Support\Collection<int, string>', $models->pluck('name', 'id'));
    assertType('Illuminate\Support\Collection<int, string>', $castUsers->pluck('id', 'id'));
    assertType('Illuminate\Support\Collection<int, bool>', $castUsers->pluck('int', 'int'));
    assertType("Illuminate\Support\Collection<'active'|'don\\'t know'|'inactive', string>", $users->pluck('name', 'enum_status'));
    assertType('Illuminate\Support\Collection<int, string>', $users->pluck('name', $integers));
    assertType('Illuminate\Support\Collection<int, string>', $users->pluck('name', $optional));
    assertType("Illuminate\Support\Collection<''|int, int<0, max>>", $addresses->pluck('id', 'nullable_foreign_id_constrained'));
    assertType('Illuminate\Support\Collection<1|2, int<0, max>>', $addresses->pluck('id', 'numeric_enum'));
    assertType('Illuminate\Support\Collection<string, int>', $users->pluck('stringButInt', 'stringButInt'));
    assertType('Illuminate\Support\Collection<(int|string), string>', $users->pluck('name', $unknown));
    assertType('Illuminate\Support\Collection<(int|string), string>', $users->pluck('name', $partlyUnknown));
    assertType('Illuminate\Support\Collection<(int|string), mixed>', $unknownSchema->pluck('name', 'id'));
    assertType('Illuminate\Support\Collection<int, string>', User::pluck('name', 'id'));
}

/**
 * @param Builder<ColumnModel> $builder
 * @param Builder<User>|Builder<Account> $models
 * @param 'name'|'code' $columns
 * @param 'name'|'unknown' $uncertain
 * @param class-string<ColumnModel> $class
 */
function columns(Builder $builder, Builder $models, string $columns, string $uncertain, string $unknown, string $class): void
{
    assertType('Illuminate\Support\Collection<int, string>', $builder->pluck('name'));
    assertType('Illuminate\Support\Collection<int, string>', $builder->pluck(column: 'name'));
    assertType('Illuminate\Support\Collection<int, string>', $builder->pluck('name', null));
    assertType('Illuminate\Support\Collection<(int|string), string>', $builder->pluck('name', 'code'));
    assertType('Illuminate\Support\Collection<int, int|string>', $builder->pluck($columns));
    assertType('Illuminate\Support\Collection<int, mixed>', $builder->pluck($uncertain));
    assertType('Illuminate\Support\Collection<int, mixed>', $builder->pluck($unknown));
    assertType('mixed', $builder->value($uncertain));
    assertType('mixed', $builder->soleValue($unknown));
    assertType('Illuminate\Support\Collection<int, int<0, max>>', $models->pluck('id'));

    assertType('Illuminate\Support\Collection<int, string>', ColumnModel::pluck('name'));
    assertType('Illuminate\Support\Collection<int, string>', $class::pluck(column: 'name'));
    assertType('string|null', ColumnModel::value('name'));
    assertType('string', ColumnModel::soleValue('name'));
    assertType('string|null', ColumnModel::valueOrFail('nickname'));
    assertType('string', $class::valueOrFail('name'));

    assertType('Illuminate\Support\Collection<int, int>', OverrideModel::pluck('name'));
    assertType('Illuminate\Support\Collection<int, int>', OverrideModel::query()->pluck('name'));
    assertType('Illuminate\Support\Collection<int, int>', (new OverrideModel())->children()->pluck('name'));
    assertType('bool', OverrideModel::value('name'));
    assertType('bool', OverrideModel::query()->value('name'));
}
