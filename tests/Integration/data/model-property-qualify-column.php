<?php

namespace ModelPropertyQualifyColumn;

use App\User;
use Illuminate\Database\Eloquent\Builder;

/** @param Builder<User> $builder */
function test(Builder $builder, User $user): void
{
    $builder->qualifyColumn('id');
    $builder->qualifyColumn('*');
    $builder->qualifyColumns(['id', '*']);
    $user->accounts()->qualifyColumn('*');

    $builder->qualifyColumn('foo');
    $builder->qualifyColumns(['*', 'foo']);
}
