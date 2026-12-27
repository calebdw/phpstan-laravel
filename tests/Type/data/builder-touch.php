<?php

namespace BuilderTouch;

use App\User;

use function PHPStan\Testing\assertType;

function touchColumns(): void
{
    assertType('int|false', User::query()->touch());
    assertType('int|false', User::query()->touch(null));
    assertType('int|false', User::query()->touch('updated_at'));
    assertType('int|false', User::query()->touch(['created_at', 'updated_at']));
}
