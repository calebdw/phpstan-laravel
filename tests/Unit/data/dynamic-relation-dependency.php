<?php

function registeredRelationDependency(\App\User $user): void
{
    $user->registeredAccounts();
}
