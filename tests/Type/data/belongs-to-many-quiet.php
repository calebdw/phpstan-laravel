<?php

namespace BelongsToManyQuiet;

use App\Role;
use App\User;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\Pivot;

use function PHPStan\Testing\assertType;

class Assignment extends Pivot {}

/** @param BelongsToMany<Role, User, Assignment, 'assignment'> $roles */
function quietly(BelongsToMany $roles): void
{
    assertType('App\Role', $roles->createQuietly(['name' => 'admin'], ['active' => true]));
    assertType('array<int, App\Role>', $roles->createManyQuietly([['name' => 'admin']], [['active' => true]]));
}
