<?php

namespace ModelPropertyJsonPaths;

use App\Account;
use App\User;
use Illuminate\Database\Eloquent\Builder;

/** @param Builder<User> $builder */
function columns(Builder $builder, User $user): void
{
    $builder->where('meta->notifications->email', true);
    $builder->where('users.meta->notifications', true);
    $builder->where(['meta->notifications' => true]);
    $builder->orWhere('meta->notifications', true);
    $builder->select(['id', 'meta->notifications as notifications'])->get(['meta->first.name']);
    $builder->update(['meta->notifications' => true]);
    $builder->pluck('meta->notifications as notifications');
    User::firstWhere('meta->notifications', true);
    $user->accounts()->where('id->key', 1);
    $user->fill(['meta->notifications' => true]);
    $user->update(['meta->notifications' => true]);

    $builder->where('missing->notifications', true);
    $builder->where('users.missing->notifications', true);
    $builder->where('missing_table.meta->notifications', true);
    $user->fill(['missing->notifications' => true]);
}

/** @param Builder<User|Account> $builder */
function modelUnion(Builder $builder): void
{
    $builder->where('id->key', 1);
    $builder->where('missing->key', 1);
}
