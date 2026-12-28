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
    assertType('Illuminate\Support\Collection<int<0, max>, string>', $users->pluck('name', 'id'));
    assertType('Illuminate\Support\Collection<int<0, max>, string>', $users->pluck(key: 'users.id', column: 'name'));
    assertType('Illuminate\Support\Collection<int<0, max>, string>', $models->pluck('name', 'id'));
    assertType('Illuminate\Support\Collection<int<0, max>, string>', $castUsers->pluck('id', 'id'));
    assertType('Illuminate\Support\Collection<int, bool>', $castUsers->pluck('int', 'int'));
    assertType("Illuminate\Support\Collection<'active'|'don\\'t know'|'inactive', string>", $users->pluck('name', 'enum_status'));
    assertType('Illuminate\Support\Collection<int, string>', $users->pluck('name', $integers));
    assertType('Illuminate\Support\Collection<int, string>', $users->pluck('name', $optional));
    assertType("Illuminate\Support\Collection<''|int<0, max>, int<0, max>>", $addresses->pluck('id', 'nullable_foreign_id_constrained'));
    assertType('Illuminate\Support\Collection<string, int>', $users->pluck('stringButInt', 'stringButInt'));
    assertType('Illuminate\Support\Collection<(int|string), string>', $users->pluck('name', $unknown));
    assertType('Illuminate\Support\Collection<(int|string), string>', $users->pluck('name', $partlyUnknown));
    assertType('Illuminate\Support\Collection<(int|string), mixed>', $unknownSchema->pluck('name', 'id'));
    assertType('Illuminate\Support\Collection<int<0, max>, string>', User::pluck('name', 'id'));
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

/**
 * @property int $id
 * @property string $name
 */
class AnnotatedUser extends User
{
    protected $table = 'users';
}

class ChildOfAnnotatedUser extends AnnotatedUser
{
}

/** @property int|null $id */
class NullableIdUser extends User
{
    protected $table = 'users';
}

/** @property int|null $nullable_foreign_id_constrained */
class NullableForeignIdAddress extends Address
{
    protected $table = 'addresses';
}

/** @mixin AnnotatedUser */
class MixinModel extends Model
{
    protected $table = 'users';
}

/**
 * @property int $id
 * @property positive-int $int
 * @property 'a'|'b' $name
 * @property 'a'|'b' $email
 * @property \Carbon\Carbon $created_at
 * @property int $stringButInt
 * @property 'a'|'b' $string
 * @property mixed $blocked
 */
class AnnotatedCastUser extends User
{
    protected $table = 'users';

    /** @var array<string, string> */
    protected $casts = [
        'id' => 'int',
        'email' => 'encrypted',
        'stringButInt' => 'int',
    ];

    /** @return 'a'|'b' */
    public function getStringAttribute(string $value): string
    {
        return $value === 'a' ? 'a' : 'b';
    }
}

/**
 * @param Builder<AnnotatedUser> $annotated
 * @param Builder<AnnotatedUser|Account> $models
 * @param HasMany<AnnotatedUser, User> $relation
 * @param Builder<AnnotatedCastUser> $casts
 */
function annotatedKeys(Builder $annotated, Builder $models, HasMany $relation, Builder $casts): void
{
    // A key follows an explicit annotation, as the value does.
    assertType('Illuminate\Support\Collection<int, int>', $annotated->pluck('id', 'id'));
    assertType('Illuminate\Support\Collection<int, string>', $annotated->pluck('name', 'users.id'));
    assertType('Illuminate\Support\Collection<int, string>', AnnotatedUser::pluck('name', 'id'));
    assertType('Illuminate\Support\Collection<int, string>', ChildOfAnnotatedUser::pluck('name', 'id'));
    assertType('Illuminate\Support\Collection<int, string>', MixinModel::pluck('name', 'id'));
    assertType('Illuminate\Support\Collection<int, string>', $relation->pluck('name', 'id'));
    assertType('Illuminate\Support\Collection<int, string>', $models->pluck('name', 'id'));

    // Null only becomes an empty string key when the column can hold it.
    assertType('Illuminate\Support\Collection<int, string>', NullableIdUser::pluck('name', 'id'));
    assertType("Illuminate\Support\Collection<''|int, int<0, max>>", NullableForeignIdAddress::pluck('id', 'nullable_foreign_id_constrained'));

    // An annotation can narrow a column that Laravel returns as it is.
    assertType('Illuminate\Support\Collection<int<1, max>, int>', $casts->pluck('id', 'int'));
    assertType("Illuminate\Support\Collection<'a'|'b', int>", $casts->pluck('id', 'name'));

    // One that covers the raw type is safe on a cast column.
    assertType('Illuminate\Support\Collection<int, int>', $casts->pluck('id', 'id'));

    // Otherwise it describes the cast value, and a key is neither cast nor accessed.
    assertType('Illuminate\Support\Collection<string, int>', $casts->pluck('id', 'email'));
    assertType('Illuminate\Support\Collection<string, int>', $casts->pluck('id', 'stringButInt'));
    assertType('Illuminate\Support\Collection<string, int>', $casts->pluck('id', 'created_at'));
    assertType('Illuminate\Support\Collection<string, int>', $casts->pluck('id', 'string'));
    assertType('Illuminate\Support\Collection<int, int>', $casts->pluck('id', 'blocked'));
}
