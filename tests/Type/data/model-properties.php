<?php

namespace ModelProperties;

use App\Account;
use App\Address;
use App\Casts\BackedEnumeration;
use App\Casts\BasicEnumeration;
use App\FooThread;
use App\FooUser;
use App\Group;
use App\GuardedModel;
use App\Role;
use App\RoleUser;
use App\Team;
use App\UlidModel;
use App\UuidModel;
use App\Thread;
use App\User;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Casts\AsStringable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Stringable;

use function PHPStan\Testing\assertType;

function test(
    User $user,
    Account $account,
    Role $role,
    Group $group,
    Team $team,
    GuardedModel $guardedModel,
    Thread $thread,
    Address $address,
    RoleUser $roleUser,
    ModelWithCasts $modelWithCasts,
    FooUser $fooUser,
    FooThread $fooThread,
): void {
    assertType('mixed', $user->newStyleAttribute);
    assertType('int', $user->stringButInt);
    assertType('string', $user->email);
    assertType('array', $user->allowed_ips);
    assertType('numeric-string', $user->floatButRoundedDecimalString);

    // A set-only Attribute leaves TGet as never, but the attribute is still
    // readable: fall back to the column, or mixed when there is no column.
    assertType('float', $user->mutated_only);
    assertType('mixed', $user->mutated_without_column);

    // A get-only Attribute leaves TSet as never. Reads stay TGet; writes to a
    // column fall back to the column type. Computed properties stay never.
    assertType('int', $user->accessed_only);
    assertType('int', $user->computed);

    // Model Casts
    assertType('int', $user->int);
    assertType('int', $user->integer);
    assertType('float', $user->real);
    assertType('float', $user->float);
    assertType('float', $user->double);
    assertType('numeric-string', $user->decimal);
    assertType('numeric-string|null', $user->nullable_decimal);
    assertType('string', $user->string);
    assertType('bool', $user->bool);
    assertType('bool', $user->boolean);
    assertType('stdClass', $user->object);
    assertType('array', $user->array);
    assertType('array', $user->json);
    assertType(Collection::class, $user->collection);
    assertType(Collection::class.'|null', $user->nullable_collection);
    assertType(Carbon::class, $user->date);
    assertType(Carbon::class, $user->datetime);
    assertType(CarbonImmutable::class, $user->immutable_date);
    assertType(CarbonImmutable::class, $user->immutable_datetime);
    assertType('int', $user->timestamp);
    assertType("'active'|'don\'t know'|'inactive'", $user->enum_status);
    assertType(BasicEnumeration::class, $user->basic_enum);
    assertType(BackedEnumeration::class, $user->backed_enum);

    // Castable
    assertType(Stringable::class, $user->castable_with_argument);

    // CastsAttributes
    assertType('App\ValueObjects\Favorites', $user->favorites);

    assertType('int<0, max>', $user->id);
    assertType('bool', $user->blocked);
    assertType('Illuminate\Support\Carbon|null', $user->created_at);
    assertType('string|null', $user->updated_at);
    assertType('array', $user->meta);
    assertType('string', $account->active);
    assertType('string', $role->id);
    assertType('string', $team->id);
    assertType('int', $group->id);
    assertType('string', $guardedModel->name);
    assertType('string', $thread->custom_property);
    assertType('Illuminate\Database\Eloquent\Casts\ArrayObject', $user->options);
    assertType('int<0, max>', count($user->options));
    assertType('Illuminate\Support\Collection<(int|string), mixed>', $user->properties);
    assertType('int<0, max>', count($user->properties));
    assertType('mixed', $user->properties->first());

    assertType('Illuminate\Support\Collection<(int|string), App\Casts\BackedEnumeration>', $user->enum_collection);
    assertType('App\Casts\BackedEnumeration|null', $user->enum_collection->first());
    assertType('Illuminate\Database\Eloquent\Casts\ArrayObject<(int|string), App\Casts\BackedEnumeration>', $user->enum_array_object);
    assertType('Illuminate\Support\Collection<(int|string), App\Casts\BackedEnumeration>|null', $user->nullable_enum_collection);
    assertType('Illuminate\Support\Collection<(int|string), UnitEnum>', $user->enum_collection_without_argument);

    assertType('non-falsy-string|null', $user->deleted_at?->format('d/m/Y'));

    assertType('string|null', $user->remember_token);
    assertType('int|numeric-string', $user->birth_year);
    assertType('string', $user->tz_stamp);
    assertType('string', $user->tz_time);
    assertType('int|numeric-string|null', $user->nullable_year);
    assertType('string', $user->spatially_indexed);
    assertType('string|null', $user->deleted_datetime_at);
    assertType('string|null', $user->deleted_tz_at);
    assertType('int<0, max>', $address->user_id);
    assertType('int<0, max>', $address->custom_foreign_id_for_name);
    assertType('string', $address->address_id);
    assertType('string', $address->nullable_address_id); // overridden by a @property
    assertType('int<0, max>', $address->foreign_id_constrained);
    assertType('int<0, max>|null', $address->nullable_foreign_id_constrained);
    assertType('App\ValueObjects\Favorites', $user->favorites);
    assertType('string', $address->uuid);
    assertType('string', $roleUser->role_id);
    assertType('int<0, max>', $roleUser->user_id);

    assertType('bool', $modelWithCasts->integer);
    assertType(Stringable::class, $modelWithCasts->string);

    // Foo Connection

    assertType('int<0, max>', $fooUser->id);
    assertType('string', $fooUser->password);
    assertType('*ERROR*', $fooUser->notaproperty);
    assertType('*ERROR*', $fooUser->floatButRoundedDecimalString);

    assertType('int<0, max>', $fooThread->id);
    assertType('bool', $fooThread->active);
}

class ModelWithCasts extends Model
{
    protected $casts = [
        'integer' => 'int',
    ];

    /**
     * @return array{integer: 'bool', string: 'Illuminate\\Database\\Eloquent\\Casts\\AsStringable:argument'}
     */
    protected function casts(): array
    {
        $argument = 'argument';

        return [
            'integer' => 'bool', // overrides the cast from the property
            'string' => AsStringable::class.':'.$argument,
        ];
    }
}

/** ULID and UUID primary keys are strings, not ints. */
function testUlidAndUuidPrimaryKeys(UlidModel $ulid, UuidModel $uuid): void
{
    assertType('string', $ulid->id);
    assertType('string', $uuid->id);
}
