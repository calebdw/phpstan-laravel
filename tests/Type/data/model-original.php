<?php

declare(strict_types=1);

namespace ModelOriginal;

use App\Account;
use App\User;
use App\UuidModel;
use Illuminate\Database\Eloquent\Model;

use function PHPStan\Testing\assertType;

function original(User $user, string $unknown, User|null $nullable): void
{
    assertType('string', $user->getOriginal('email'));
    assertType('int<0, max>', $user->getOriginal('id'));
    assertType('Illuminate\Support\Carbon|null', $user->getOriginal('created_at'));
    assertType('array', $user->getOriginal('meta'));
    assertType('bool', $user->getOriginal('blocked'));
    assertType('App\Casts\BackedEnumeration', $user->getOriginal('backed_enum'));
    assertType('int', $user->getOriginal('computed'));
    assertType('int', $user->getOriginal('stringButInt'));
    assertType('string', $user->getOriginal('propertyDefinedOnlyInAnnotation'));
    assertType('string', $user->getOriginal(key: 'email'));
    assertType('string|null', $nullable?->getOriginal('email'));
    assertType('string|null', $user->getOriginal('name', null));
    assertType('string|false', $user->getOriginal('name', false));
    assertType('1|string', $user->getOriginal('name', static fn (): int => 1));
    // A cast or an accessor also runs on the default.
    assertType('bool', $user->getOriginal('blocked', false));
    assertType('bool|null', $user->getOriginal('blocked', null));
    assertType('string', $user->getOriginal('email', false));
    assertType('Illuminate\Support\Carbon|null', $user->getOriginal('created_at', false));
    assertType('mixed', $user->getOriginal('meta', '123'));
    assertType('mixed', $user->getOriginal('meta', 'null'));
    assertType('int', $user->getOriginal('computed', null));
    assertType('int<-1, max>', $user->getOriginal('id', -1));
    assertType('array|null', $user->getOriginal('meta', null));
    // A native property of the model is not an attribute.
    assertType('mixed', $user->getOriginal('exists'));
    assertType('array<string, mixed>', $user->getOriginal());
    assertType('array<string, mixed>', $user->getOriginal(null));
    assertType('mixed', $user->getOriginal(''));
    assertType('mixed', $user->getOriginal('0'));
    assertType('mixed', $user->getOriginal($unknown));
    assertType('mixed', $user->getOriginal('unknown_attribute'));
    assertType('mixed', $user->getOriginal('email.domain'));
    assertType('mixed', $user->getOriginal('accounts'));
    assertType('mixed', $user->getOriginal('registeredScoped'));
}

function rawOriginal(User $user, string $unknown, User|null $nullable): void
{
    assertType('string', $user->getRawOriginal('name'));
    // The original value is whatever was assigned when a primitive cast, a timestamp cast or a set mutator applies.
    assertType('mixed', $user->getRawOriginal('id'));
    assertType('mixed', $user->getRawOriginal('email'));
    assertType('string|null', $user->getRawOriginal('created_at'));
    assertType('mixed', $user->getRawOriginal('blocked'));
    assertType('string', $user->getRawOriginal('backed_enum'));
    assertType('string', $user->getRawOriginal('meta'));
    assertType('mixed', $user->getRawOriginal('stringButInt'));
    assertType("'active'|'don\\'t know'|'inactive'", $user->getRawOriginal('enum_status'));
    assertType('mixed', $user->getRawOriginal('decimal'));
    assertType('mixed', $user->getRawOriginal('nullable_decimal'));
    assertType('mixed', $user->getRawOriginal('timestamp'));
    assertType('string|null', $user->getRawOriginal('email_verified_at'));
    assertType('string', $user->getRawOriginal('allowed_ips'));
    assertType('string|null', $user->getRawOriginal('options'));
    assertType('string', $user->getRawOriginal('secret'));
    assertType('string', $user->getRawOriginal('date'));
    assertType('string|null', $user->getRawOriginal('updated_at'));
    assertType('string', $user->getRawOriginal(key: 'name'));
    assertType('string|null', $nullable?->getRawOriginal('name'));
    assertType('string|null', $user->getRawOriginal('name', null));
    assertType('string|false', $user->getRawOriginal('name', false));
    assertType('1|string', $user->getRawOriginal('name', static fn (): int => 1));
    assertType('array<string, mixed>', $user->getRawOriginal());
    assertType('array<string, mixed>', $user->getRawOriginal(null));
    assertType('mixed', $user->getRawOriginal(''));
    assertType('mixed', $user->getRawOriginal($unknown));
    assertType('mixed', $user->getRawOriginal('computed'));
    assertType('mixed', $user->getRawOriginal('propertyDefinedOnlyInAnnotation'));
    assertType('mixed', $user->getRawOriginal('unknown_column'));
    assertType('mixed', $user->getRawOriginal('users.email'));
    assertType('mixed', $user->getRawOriginal('unknown_attribute'));
}

/**
 * @param 'email'|'name' $key
 * @param 'email'|'unknown_attribute' $partlyKnown
 */
function unions(
    User|Account $model,
    User|UuidModel $differentKeys,
    User $user,
    Model $unknownModel,
    string $key,
    string $partlyKnown,
): void {
    assertType('int<0, max>', $model->getOriginal('id'));
    assertType('mixed', $model->getRawOriginal('id'));
    assertType('mixed', $differentKeys->getOriginal('email'));
    assertType('mixed', $differentKeys->getRawOriginal('email'));
    assertType('string', $user->getOriginal($key));
    assertType('mixed', $user->getRawOriginal($key));
    assertType('mixed', $user->getOriginal($partlyKnown));
    assertType('mixed', $user->getRawOriginal($partlyKnown));
    assertType('mixed', $unknownModel->getOriginal('email'));
    assertType('mixed', $unknownModel->getRawOriginal('email'));
}

/** @property string $email */
class OriginalOverride extends Model
{
    public function getOriginal($key = null, $default = null): int
    {
        return 42;
    }

    public function getRawOriginal($key = null, $default = null): bool
    {
        return false;
    }
}

function overrides(OriginalOverride $custom, User|OriginalOverride $models): void
{
    assertType('int', $custom->getOriginal('email'));
    assertType('bool', $custom->getRawOriginal('email'));
    assertType('int|string', $models->getOriginal('email'));
    assertType('bool|string', $models->getRawOriginal('name'));
}

final class OriginalMutators extends Model
{
    protected $table = 'users';

    protected $casts = ['email_verified_at' => 'datetime:Y-m-d'];

    public function setNameAttribute(string $value): void
    {
        $this->attributes['name'] = strtolower($value);
    }
}

function storedAsAssigned(OriginalMutators $model, User $user): void
{
    assertType('mixed', $model->getRawOriginal('name'));
    assertType('mixed', $model->getRawOriginal('email_verified_at'));
    assertType('string', $model->getRawOriginal('email'));
    // A class cast whose set() declares no type.
    assertType('mixed', $user->getRawOriginal('favorites'));
}

/** @implements \Illuminate\Contracts\Database\Eloquent\CastsAttributes<int, int> */
final class IntegerSetCast implements \Illuminate\Contracts\Database\Eloquent\CastsAttributes
{
    public function get(Model $model, string $key, mixed $value, array $attributes): int
    {
        return (int) $value;
    }

    public function set(Model $model, string $key, mixed $value, array $attributes): int
    {
        return (int) $value;
    }
}

final class OriginalClassCasts extends Model
{
    protected $table = 'users';

    protected $casts = [
        'email' => IntegerSetCast::class,
        'unknown_column' => IntegerSetCast::class,
    ];
}

function classCastsAndUnions(OriginalClassCasts $model, User|OriginalMutators $models): void
{
    assertType('int|string', $model->getRawOriginal('email'));
    assertType('mixed', $model->getRawOriginal('unknown_column'));
    assertType("'dflt'|bool", $models->getOriginal('blocked', 'dflt'));
    assertType('bool|null', $models->getOriginal('blocked', null));
}

final class OriginalStringable extends Model
{
    protected $table = 'users';

    protected $casts = ['id' => \Illuminate\Database\Eloquent\Casts\AsStringable::class];
}

function frameworkClassCast(OriginalStringable $model): void
{
    assertType('int<0, max>|string|null', $model->getRawOriginal('id'));
}
