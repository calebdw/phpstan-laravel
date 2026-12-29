<?php

declare(strict_types=1);

namespace CacheLock;

use App\User;
use Illuminate\Cache\Lock;
use Illuminate\Cache\RedisLock;
use Illuminate\Contracts\Cache\Lock as LockContract;
use Illuminate\Support\Facades\Cache;

use function PHPStan\Testing\assertType;

function testFacadeAndHelper(int $id): void
{
    assertType('App\User|false', Cache::lock('key', 30)->get(fn () => User::findOrFail($id)));
    assertType('App\User', Cache::lock('key', 30)->block(5, fn () => User::findOrFail($id)));
    assertType('App\User|null', Cache::lock('key', 30)->block(5, fn () => User::find($id)));
    assertType('App\User|false', cache()->lock('key', 30)->get(fn () => User::findOrFail($id)));
    assertType('App\User|false', Cache::restoreLock('key', 'owner')->get(fn () => User::findOrFail($id)));
}

function testWithoutCallback(LockContract $contract, Lock $lock): void
{
    assertType('bool', $contract->get());
    assertType('true', $contract->block(5));
    assertType('bool', $lock->get());
    assertType('true', $lock->block(5));
}

function testImplementations(LockContract|Lock $either, Lock $lock, RedisLock $redis): void
{
    assertType('App\User|false', $either->get(fn () => new User()));
    assertType('App\User', $either->block(5, fn () => new User()));
    assertType('App\User|false', $lock->get(fn () => new User()));
    assertType('App\User', $lock->block(5, fn () => new User()));
    assertType('App\User|false', $redis->get(fn () => new User()));
    assertType('App\User', $redis->block(5, fn () => new User()));
}

/** @param (callable(): string)|null $callback */
function testNullableCallback(LockContract $lock, callable|null $callback, callable $untyped): void
{
    assertType('bool|string', $lock->get($callback));
    assertType('string|true', $lock->block(5, $callback));
    assertType('mixed', $lock->get($untyped));
    assertType('mixed', $lock->block(5, $untyped));
}

function testVoidCallback(LockContract $lock): void
{
    assertType('false|null', $lock->get(function (): void {
    }));
}
