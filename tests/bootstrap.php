<?php

declare(strict_types=1);

use App\CustomGuard;
use App\FirstCustomQueryBuilder;
use App\Importer;
use App\SecondCustomQueryBuilder;
use App\SearchablePost;
use Illuminate\Auth\RequestGuard;
use Illuminate\Auth\SessionGuard;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Arr;
use Illuminate\Support\Benchmark;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Number;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

new SearchablePost();
App\DynamicRelationModel::registerScopedRelation();

App\User::resolveRelationUsing('registeredAccounts', fn ($u) => $u->hasMany(App\Account::class));
App\User::resolveRelationUsing('registeredAddress', fn (App\User $u) => $u->belongsTo(App\Address::class));
App\DynamicRelationModel::resolveRelationUsing('latest', fn ($m) => $m->hasMany(App\Account::class));
App\DynamicRelationModel::resolveRelationUsing('registeredNative', fn ($m) => $m->hasMany(App\Account::class));
App\ChildUser::resolveRelationUsing('registeredChildOnly', fn ($u) => $u->hasMany(App\Post::class));
App\ChildUser::resolveRelationUsing('registeredAddress', fn ($u) => $u->belongsTo(App\Post::class));
App\User::resolveRelationUsing('registeredRecursive', fn ($u) => $u->registeredRecursive());
App\Team::resolveRelationUsing('registeredAccounts', fn ($t) => $t->hasMany(App\Post::class));

$registeredRelatedModel = App\Account::class;
App\User::resolveRelationUsing('registeredCaptured', fn ($u) => $u->hasMany($registeredRelatedModel));
unset($registeredRelatedModel);

App\GenericRelationModel::resolveRelationUsing('registeredAccounts', fn ($m) => $m->hasMany(App\Account::class));

Builder::macro('globalCustomMacro', static function (string $arg = 'foobar', int $b = 5): string {
    return $arg;
});

Builder::macro('modelBoundMacro', function (): string {
    return $this->getModel()::class;
});

\Illuminate\Database\Query\Builder::macro('globalCustomDatabaseQueryMacro', static function (string $arg = 'foobar', int $b = 5): string {
    return $arg;
});

FirstCustomQueryBuilder::macro('customScalar', fn (int $v): int => $v);
SecondCustomQueryBuilder::macro('customScalar', fn (int $v): string => (string) $v);
FirstCustomQueryBuilder::macro('count', fn (): string => 'shadowed');

Route::macro('facadeMacro', static function (): int {
    return 5;
});

Route::macro('facadePlainClosureMacro', function (): int {
    return 5;
});

SessionGuard::macro('sessionGuardMacro', static function (): int {
    return 5;
});

RequestGuard::macro('requestGuardMacro', static function (): int {
    return 5;
});

Str::macro('trimMacro', 'trim');
Str::macro('asciiAliasMacro', Str::class . '::ascii');

foreach ([Arr::class, Str::class, Number::class, Benchmark::class, Rule::class] as $staticMacroClass) {
    $staticMacroClass::macro('plainClosureMacro', function (): string {
        return 'x';
    });
}

// Both closure styles on one class, so each call form can be exercised against
// each. The closure style is how a macro declares which form it is for.
Collection::macro('staticClosureMacro', static function (): string {
    return 'x';
});
Collection::macro('plainClosureMacro', function (): string {
    return 'x';
});

Collection::macro('bodyLiteral', fn () => 'literal');
Collection::macro('bodyFirst', fn (): mixed => $this->first());
Collection::macro('bodyTake', function (): Collection {
    return $this->take(2);
});
Collection::macro('bodyArray', function (): array {
    return $this->all();
});
Collection::macro('bodyKeys', fn () => $this->keys());
Collection::macro('bodyRecursive', fn ($n) => $n ? $this->bodyRecursive($n - 1) : 'done');
Collection::macro('bodyAmbiguousA', fn () => 1); Collection::macro('bodyAmbiguousB', fn () => 'b');
Collection::macro('bodyNested', fn () => fn () => 'nested');
Collection::macro('bodyFirstClass', strlen(...));

$captured = ['key' => 1];
Collection::macro('bodyCaptured', function () use ($captured): array {
    return $captured;
});

Builder::macro('bodyModel', fn () => $this->first());
Builder::macro('bodyBuilder', function (): Builder {
    return $this->where('id', 1);
});


Cache::macro('rememberIf', static fn ($cond, $key, $ttl, $callback): mixed => $cond ? Cache::remember($key, $ttl, $callback) : $callback());

Importer::macro('foo', fn () => $this);

class CustomCollectionMacro
{
    public function registerMacro(): void
    {
        Collection::macro('customCollectionMacro', [$this, 'customMacro']);
        Collection::macro('customCollectionMacroString', [self::class, 'customMacroString']);
    }

    public function customMacro(): string
    {
        return 'customMacro';
    }

    public function customMacroString(): string
    {
        return 'customMacroString';
    }
}

(new CustomCollectionMacro())->registerMacro();

enum FooEnum: string
{
    case Foo = 'foo';
}

Builder::macro('macroWithEnumDefaultValue', static function (string $arg = 'foobar', $b = FooEnum::Foo): string {
    return $arg;
});

Auth::extend('custom', static fn ($app, $name, array $config): CustomGuard => new CustomGuard(
    Auth::createUserProvider($config['provider']),
));
