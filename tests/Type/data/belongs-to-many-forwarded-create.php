<?php

namespace BelongsToManyForwardedCreate;

use App\Role;
use App\User;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\Pivot;

use function PHPStan\Testing\assertType;

/** @param BelongsToMany<Role, User, Pivot, 'assignment'> $roles */
function forwarded(BelongsToMany $roles): void
{
    assertType('App\Role', $roles->forceCreate(['name' => 'admin']));
    assertType('App\Role', $roles->forceCreateQuietly(['name' => 'admin']));
}
