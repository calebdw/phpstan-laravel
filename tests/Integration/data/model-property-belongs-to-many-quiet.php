<?php

/** @var \App\User $user */
$user->roles()->createQuietly(['missing' => 'value']);
$user->roles()->createManyQuietly([['missing' => 'value']]);
$user->roles()->createQuietly(['name' => 'admin'], ['active' => true]);
$user->roles()->createManyQuietly([['name' => 'admin']], [['active' => true]]);
