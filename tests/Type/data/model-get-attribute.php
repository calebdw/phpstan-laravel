<?php

declare(strict_types=1);

namespace ModelGetAttribute;

use App\Account;
use App\GenericRouteKeyModel;
use App\User;
use App\UuidModel;
use Illuminate\Database\Eloquent\Model;

use function PHPStan\Testing\assertType;

function attributes(User $user, string $unknown, User|null $nullable): void
{
    assertType('string', $user->getAttribute('email'));
    assertType('int<0, max>', $user->getAttribute('id'));
    assertType('Illuminate\Support\Carbon|null', $user->getAttribute('created_at'));
    assertType('Carbon\CarbonImmutable', $user->getAttribute('immutable_datetime'));
    assertType('bool', $user->getAttribute('blocked'));
    assertType('numeric-string', $user->getAttribute('decimal'));
    assertType('App\Casts\BackedEnumeration', $user->getAttribute('backed_enum'));
    assertType('int', $user->getAttribute('computed'));
    assertType('int', $user->getAttribute('stringButInt'));
    assertType('string', $user->getAttribute(key: 'email'));
    assertType('string|null', $nullable?->getAttribute('email'));
    assertType('null', $user->getAttribute(''));
    assertType('null', $user->getAttribute('0'));
    assertType('mixed', $user->getAttribute($unknown));
    assertType('mixed', $user->getAttribute('unknown_attribute'));
    assertType('mixed', $user->getAttribute('table'));
    assertType('mixed', $user->getAttribute('email.domain'));
    assertType('App\AccountCollection<int, App\Account>', $user->getAttribute('accounts'));
    assertType('array<string, mixed>', $user->getAttributes());
}

/**
 * @param 'email'|'id' $key
 * @param 'email'|'unknown_attribute' $partlyKnown
 * @param 'email'|numeric-string $partlyDynamic
 * @param GenericRouteKeyModel<'slug-value'> $generic
 * @param User&object{extra: string} $intersection
 */
function unions(
    User|Account $model,
    User|UuidModel $differentKeys,
    User $user,
    Model $unknownModel,
    string $key,
    string $partlyKnown,
    string $partlyDynamic,
    GenericRouteKeyModel $generic,
    User $intersection,
): void {
    assertType('int<0, max>', $model->getAttribute('id'));
    assertType('int<0, max>|string', $differentKeys->getAttribute('id'));
    assertType('mixed', $differentKeys->getAttribute('email'));
    assertType('int<0, max>|string', $user->getAttribute($key));
    assertType('mixed', $user->getAttribute($partlyKnown));
    assertType('mixed', $user->getAttribute($partlyDynamic));
    assertType('mixed', $unknownModel->getAttribute('email'));
    assertType("'slug-value'", $generic->getAttribute('slug'));
    assertType('string', $intersection->getAttribute('email'));
}

/** @property string $email */
class AttributeOverride extends Model
{
    public function getAttribute($key): int
    {
        return 42;
    }
}

trait OverridesAttribute
{
    public function getAttribute($key): bool
    {
        return false;
    }
}

/** @property string $email */
class TraitOverride extends Model
{
    use OverridesAttribute;
}

function overrides(AttributeOverride $custom, TraitOverride $trait, User|AttributeOverride $models): void
{
    assertType('int', $custom->getAttribute('email'));
    assertType('bool', $trait->getAttribute('email'));
    assertType('int|string', $models->getAttribute('email'));
}

/**
 * @template TValue of int|string
 * @param GenericRouteKeyModel<TValue> $model
 */
function template(GenericRouteKeyModel $model): void
{
    assertType('TValue of int|string (function ModelGetAttribute\template(), argument)', $model->getAttribute('slug'));
}
