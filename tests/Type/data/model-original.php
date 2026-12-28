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
    assertType('bool', $user->getOriginal('blocked'));
    assertType('App\Casts\BackedEnumeration', $user->getOriginal('backed_enum'));
    assertType('int', $user->getOriginal('computed'));
    assertType('int', $user->getOriginal('stringButInt'));
    assertType('string', $user->getOriginal('propertyDefinedOnlyInAnnotation'));
    assertType('string', $user->getOriginal(key: 'email'));
    assertType('string|null', $nullable?->getOriginal('email'));
    assertType('string|null', $user->getOriginal('email', null));
    assertType('string|false', $user->getOriginal('email', false));
    assertType('1|string', $user->getOriginal('email', static fn (): int => 1));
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
    assertType('string', $user->getRawOriginal('email'));
    assertType('int<0, max>', $user->getRawOriginal('id'));
    assertType('string|null', $user->getRawOriginal('created_at'));
    assertType('bool|int', $user->getRawOriginal('blocked'));
    assertType('string', $user->getRawOriginal('backed_enum'));
    assertType('string', $user->getRawOriginal('meta'));
    assertType('string', $user->getRawOriginal('stringButInt'));
    assertType("'active'|'don\\'t know'|'inactive'", $user->getRawOriginal('enum_status'));
    assertType('float|int|numeric-string', $user->getRawOriginal('decimal'));
    assertType('float|int|numeric-string|null', $user->getRawOriginal('nullable_decimal'));
    assertType('string', $user->getRawOriginal(key: 'email'));
    assertType('string|null', $nullable?->getRawOriginal('email'));
    assertType('string|null', $user->getRawOriginal('email', null));
    assertType('string|false', $user->getRawOriginal('email', false));
    assertType('1|string', $user->getRawOriginal('email', static fn (): int => 1));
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
    assertType('int<0, max>', $model->getRawOriginal('id'));
    assertType('mixed', $differentKeys->getOriginal('email'));
    assertType('mixed', $differentKeys->getRawOriginal('email'));
    assertType('string', $user->getOriginal($key));
    assertType('string', $user->getRawOriginal($key));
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
    assertType('bool|string', $models->getRawOriginal('email'));
}
