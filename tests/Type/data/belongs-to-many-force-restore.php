<?php

namespace BelongsToManyForceRestore;

use App\Role;
use App\User;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\Pivot;

use function PHPStan\Testing\assertType;

class Assignment extends Pivot {}

/** @param BelongsToMany<Role, User, Assignment, 'assignment'> $roles */
function forceAndRestore(BelongsToMany $roles): void
{
    assertType('App\Role', $roles->forceCreate(['name' => 'admin'], ['active' => true]));
    assertType('App\Role', $roles->forceCreateQuietly(['name' => 'admin']));
    assertType('App\Role', $roles->restoreOrCreate(['name' => 'admin'], ['name' => 'updated']));
    assertType('App\Role', $roles->createOrRestore(['name' => 'admin'], fn () => ['name' => 'updated']));
}
