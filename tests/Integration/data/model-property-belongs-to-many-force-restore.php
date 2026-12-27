<?php

/** @var \App\User $user */
$user->roles()->forceCreate(['missing' => 'value']);
$user->roles()->forceCreateQuietly(['missing' => 'value']);
$user->roles()->restoreOrCreate(['missing' => 'value']);
$user->roles()->restoreOrCreate(['name' => 'admin'], ['missing' => 'value']);
$user->roles()->restoreOrCreate(['name' => 'admin'], fn () => ['missing' => 'value']);
$user->roles()->createOrRestore(['missing' => 'value']);
$user->roles()->createOrRestore(['name' => 'admin'], ['missing' => 'value']);
$user->roles()->createOrRestore(['name' => 'admin'], fn () => ['missing' => 'value']);
$user->roles()->forceCreate(['name' => 'admin'], ['active' => true]);
$user->roles()->forceCreateQuietly(['name' => 'admin'], ['active' => true]);
$user->roles()->restoreOrCreate(['name' => 'admin'], ['name' => 'updated'], ['active' => true]);
$user->roles()->createOrRestore(['name' => 'admin'], fn () => ['name' => 'updated']);
