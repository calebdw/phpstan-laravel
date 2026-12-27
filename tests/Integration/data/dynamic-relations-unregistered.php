<?php

namespace DynamicRelationsUnregistered;

use App\User;

function unregistered(User $user): void
{
    $user->registeredMissing();
    $accounts = $user->registeredMissing;
}
