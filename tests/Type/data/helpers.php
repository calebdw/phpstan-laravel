<?php

namespace Helpers;

use App\User;
use Exception;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Str;
use CalebDW\PhpstanLaravel\Support\ApplicationResolver;
use Throwable;

use function PHPStan\Testing\assertType;

/**
 * @param int|null     $value
 * @param int|(\Closure(mixed): string) $intOrClosure
 *
 * @return void
 * @throws Throwable
 */
function test(?int $value = 0, int|\Closure $intOrClosure = 0, int|\Closure $intOrClosureWithNoDocBlock = 0): void
{
    assertType('Illuminate\Foundation\Application', app());
    assertType('CalebDW\PhpstanLaravel\Support\ApplicationResolver', app(ApplicationResolver::class));
    assertType('Illuminate\Auth\AuthManager', app('auth'));
    assertType('CalebDW\PhpstanLaravel\Support\ApplicationResolver', resolve(ApplicationResolver::class));
    assertType('Illuminate\Auth\AuthManager', resolve('auth'));

    assertType('Illuminate\Auth\AuthManager', auth());
    assertType('App\CustomGuard|Illuminate\Auth\SessionGuard|Illuminate\Auth\TokenGuard', auth()->guard());
    assertType('Illuminate\Auth\SessionGuard', auth()->guard('web'));
    assertType('Illuminate\Auth\SessionGuard', auth()->guard('admin'));
    assertType('Illuminate\Auth\TokenGuard', auth()->guard('api'));
    assertType('App\CustomGuard', auth()->guard('custom'));
    assertType('Illuminate\Contracts\Auth\Guard', auth()->guard('unknown'));
    assertType('Illuminate\Auth\SessionGuard', auth('web'));
    assertType('Illuminate\Auth\SessionGuard', auth('admin'));
    assertType('Illuminate\Auth\TokenGuard', auth('api'));
    assertType('App\CustomGuard', auth('custom'));
    assertType('Illuminate\Contracts\Auth\Guard', auth('unknown'));
    assertType('App\Admin|App\User|null', auth()->user());
    assertType('App\Admin|App\User', auth()->authenticate());
    assertType('bool', auth()->check());
    assertType('App\User|null', auth()->guard('web')->user());
    assertType('App\User', auth()->guard('web')->authenticate());
    assertType('App\User|null', auth('web')->user());
    assertType('App\User', auth('web')->authenticate());
    assertType('App\Admin|null', auth()->guard('admin')->user());
    assertType('App\Admin|null', auth('admin')->user());
    assertType('App\Admin', auth('admin')->authenticate());
    assertType('App\User|null', auth('api')->user());
    assertType('App\User', auth('api')->authenticate());
    assertType('int|string|null', auth()->id());
    assertType('int|string|null', auth('web')->id());
    assertType('int|string|null', auth('admin')->id());
    assertType('Illuminate\Contracts\Auth\Authenticatable|false', auth()->loginUsingId(1));
    assertType('null', auth()->login(new User()));

    assertType('Illuminate\Support\Carbon', now());
    assertType('Illuminate\Support\Carbon', today());

    assertType('Illuminate\Http\RedirectResponse', redirect('/'));
    assertType('Illuminate\Routing\Redirector', redirect());

    assertType('Illuminate\Http\Request', request());
    assertType('mixed', request('foo'));
    assertType('array<string, mixed>', request(['foo', 'bar']));

    assertType('\'ok\'|null', rescue(function () {
        if (mt_rand(0, 1)) {
            throw new Exception();
        }

        return 'ok';
    }));

    assertType('\'failed\'|\'ok\'', rescue(function () {
        if (mt_rand(0, 1)) {
            throw new Exception();
        }

        return 'ok';
    }, 'failed'));

    assertType('0|\'ok\'', rescue(function () {
        if (mt_rand(0, 1)) {
            throw new Exception();
        }

        return 'ok';
    }, function () {
        return 0;
    }));

    assertType('0|\'ok\'', rescue(function () {
        if (mt_rand(0, 1)) {
            throw new Exception();
        }

        return 'ok';
    }, function (Throwable $e) {
        return 0;
    }));

    assertType('\'failed\'|\'ok\'', rescue(function () {
        if (mt_rand(0, 1)) {
            throw new Exception();
        }

        return 'ok';
    }, 'failed', false));

    assertType('Illuminate\Http\Response', response('foo'));
    assertType('Illuminate\Contracts\Routing\ResponseFactory', response());

    assertType('null', retry(3, function () {
    }));

    assertType('5', retry(3, function (): int {
        return 5;
    }));

    assertType('App\User|null', retry(5, function (): ?User {
        return User::first();
    }, 0, function (): bool {
        return true;
    }));

    assertType('false', retry(5, function (int $attempt): bool {
        return false;
    }, 0, function (Exception $e): bool {
        return true;
    }));

    assertType('Illuminate\Support\Stringable', str('foo'));
    assertType('object', str());
    assertType('non-empty-string', base_path('composer.json'));
    assertType('string', base_path());
    assertType('string', base_path(''));

    assertType("'Laravel'", Str::replace('foo', 'bar', 'Laravel'));
    assertType("array{'Laravel', 'Framework'}", Str::replace('foo', 'bar', ['Laravel', 'Framework']));
    assertType('array<int|string, string>', Str::replace('foo', 'bar', collect(['Laravel', 'Framework'])));

    assertType('App\User', tap(new User(), function (User $user): void {
        $user->name = 'Can Vural';
        $user->save();
    }));

    assertType('Illuminate\Support\HigherOrderTapProxy<App\User>', tap(new User()));
    assertType('Illuminate\Support\HigherOrderTapProxy<App\User>', tap(value: new User()));
    assertType('App\User', tap(new User())->update(['name' => 'Taylor Otwell']));
    assertType('App\User', tap(new User())->save());
    assertType('Illuminate\Validation\Validator', tap(validator([], []))->addReplacers());

    assertType('string', url('/path'));
    assertType('Illuminate\Contracts\Routing\UrlGenerator', url());

    assertType('Illuminate\Contracts\Validation\Factory', validator());
    assertType('Illuminate\Validation\Validator<array{foo: mixed}>', validator(['foo' => 'bar'], ['foo' => 'required']));
    assertType('array', validator(['foo' => 'bar'], ['foo' => 'required'])->valid());

    assertType('App\User|null', value(function (): ?User {
        return User::first();
    }));

    assertType('5', value(5));
    assertType('int|string', value($intOrClosure));
    assertType('mixed', value($intOrClosureWithNoDocBlock));

    // Only a Closure is called, so a callable string comes back as it is.
    assertType("'time'", value('time'));
    assertType('int<1, max>', value(time(...)));

    assertType('array<string, mixed>|null', transform(User::first(), fn (User $user) => $user->getAttributes()));
    assertType('array<string, mixed>', transform(User::sole(), fn (User $user) => $user->getAttributes()));

    // falls back to default if provided
    assertType("1|'default'", transform(optional(), fn () => 1, 'default'));
    // default as callable
    assertType('1|\'string\'', transform(optional(), fn () => 1, fn () => 'string'));

    // non empty values
    assertType('1', transform('filled', fn () => 1));
    assertType('1', transform(['filled'], fn () => 1));
    assertType('1', transform(new User(), fn () => 1));

    // "empty" values
    assertType('null', transform(null, fn () => 1));
    assertType('null', transform('', fn () => 1));
    assertType('null', transform([], fn () => 1));

    if (filled($value)) {
        assertType('int', $value);
    } else {
        assertType('int|null', $value);
    }

    if (blank($value)) {
        assertType('int|null', $value);
    } else {
        assertType('int', $value);
    }

    assertType('bool|string|null', env('foo'));
    assertType('bool|string|null', env('foo', null));
    assertType('120|bool|string|null', env('foo', 120));
    assertType('bool|string|null', env('foo', ''));
    assertType('bool|string|null', env('foo', false));

    assertType('true', literal(true));
    assertType('int<0, 10>', literal(random_int(0, 10)));
    assertType("object{bar: 'bar'}&stdClass", literal(bar: "bar"));
    assertType("object{foo: 22, bar: 'bar'}&stdClass", literal(foo: 22, bar: "bar"));
    assertType("object{foo: int<0, 5>, bar: 'bar'}&stdClass", literal(foo: random_int(0, 5), bar: "bar"));
    assertType("object{}&stdClass", literal(new \stdClass()));
    assertType("object{}&stdClass", literal());
    assertType("object{0: 'bar', 1: 'foo'}&stdClass", literal('bar', 'foo'));
    assertType("object{0: 4, bar: 'foo'}&stdClass", literal(4, bar:'foo'));
    assertType("App\User", literal(new User()));
    assertType("array{foo: 22, bar: 'bar'}", literal(['foo' => 22, 'bar' => "bar"]));
    assertType("object{0: 5, 1: 7}&stdClass", literal(...[5,7]));
    assertType("object{foo: 22, bar: 'bar'}&stdClass", literal(...['foo' => 22, 'bar' => "bar"]));

    assertType('Illuminate\Config\Repository', config());
    assertType('null', config(['auth.defaults' => 'bar']));
    assertType('array{guard: string, passwords: string}|null', config('auth.defaults'));
    assertType('array{guard: string, passwords: string}', Config::array('auth.defaults'));
    assertType('string|null', config('auth.defaults.guard'));
    assertType("'bar'|array{guard: string, passwords: string}", config('auth.defaults', 'bar'));
    $var = 'auth.defaults';
    assertType('array{guard: string, passwords: string}|null', config($var));
    assertType('array{guard: string, passwords: string}|null', Config::get('auth.defaults'));
    assertType("array{'auth.defaults': array{guard: string, passwords: string}, 'auth.guards.web': array{driver: string, provider: string}}", Config::get(['auth.defaults', 'auth.guards.web']));
    assertType("array{'auth.defaults': array{guard: string, passwords: string}, 'auth.guards.web': array{driver: string, provider: string}}", Config::getMany(['auth.defaults' => 'baz', 'auth.guards.web' => 'foo']));
    /** @var 'auth.defaults'|'auth.guards.web' $var */
    assertType('array{driver: string, provider: string}|array{guard: string, passwords: string}|null', Config::get($var));
    assertType('array{driver: string, provider: string}|array{guard: string, passwords: string}|null', config($var));
    assertType('mixed', config('nonexistent'));
    assertType('mixed', config('auth.null'));
    assertType("Illuminate\Support\Collection<'guard'|'passwords', string>", Config::collection('auth.defaults'));
    // not an array, so the declared return type stands
    assertType('Illuminate\Support\Collection<(int|string), mixed>', Config::collection('auth.defaults.guard'));
}

/** @param 'api'|'custom' $guard */
function testAuthGuardUnion(string $guard): void
{
    assertType('App\CustomGuard|Illuminate\Auth\TokenGuard', auth($guard));
    assertType('App\User|null', auth($guard)->user());
}

function testConfigRepository(\Illuminate\Config\Repository $repository, \Illuminate\Contracts\Config\Repository $contract): void
{
    assertType('array{guard: string, passwords: string}|null', $repository->get('auth.defaults'));
    assertType('string|null', $repository->get('auth.defaults.guard'));
    assertType("'bar'|array{guard: string, passwords: string}", $repository->get('auth.defaults', 'bar'));
    assertType('array{guard: string, passwords: string}', $repository->array('auth.defaults'));
    assertType("array{'auth.defaults': array{guard: string, passwords: string}}", $repository->getMany(['auth.defaults']));
    assertType("Illuminate\Support\Collection<'guard'|'passwords', string>", $repository->collection('auth.defaults'));
    assertType('mixed', $repository->get('nonexistent'));

    assertType('array{guard: string, passwords: string}|null', $contract->get('auth.defaults'));
    assertType('string|null', $contract->get('auth.defaults.guard'));
    assertType('mixed', $contract->get('nonexistent'));
}

/**
 * @param array{loo:'loo'}|array{foo:'foo',bar:'baa'} $parameter
 */
function testUnion($parameter): int {
    assertType("(object{foo: 'foo', bar: 'baa'}&stdClass)|(object{loo: 'loo'}&stdClass)", literal(...$parameter));

    return 0;
};

/**
 * @param list<int> $ints
 * @param array<string, string> $map
 */
function testHeadLast(array $ints, array $map): void
{
    assertType('int|false', head($ints));
    assertType('string|false', last($map));
}
