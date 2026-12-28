<?php

declare(strict_types=1);

namespace Tests\Integration;

use PHPStan\Analyser\Analyser;
use PHPStan\Analyser\Error;
use PHPStan\File\FileHelper;
use PHPStan\Testing\PHPStanTestCase;
use PHPUnit\Framework\Attributes\DataProvider;
use Throwable;

use function count;
use function implode;
use function Orchestra\Testbench\laravel_version_compare;
use function sprintf;

class IntegrationTest extends PHPStanTestCase
{
    /** @return iterable<array{0: string, 1?: array<int, array<int, string>>, 2?: bool}> */
    public static function dataIntegrationTests(): iterable
    {
        self::getContainer();

        yield 'resource-collections' => [
            __DIR__ . '/data/resource-collections.php',
            [44 => ['Call to an undefined method ResourceCollectionsIntegration\UserResource::missingResourceMethod().']],
            true,
        ];

        yield 'resource-inference' => [
            __DIR__ . '/data/resource-inference.php',
            [46 => ['Parameter #1 $string of function strlen expects string, int<0, max> given.']],
            true,
        ];

        yield 'arr-predicate-callback' => [
            __DIR__ . '/data/arr-predicate-callback.php',
            [10 => ['Parameter #2 $callback of static method Illuminate\Support\Arr::every() expects callable(int, string): bool, Closure(string, int): bool given.']],
        ];

        yield 'dynamic-relations-unregistered' => [
            __DIR__ . '/data/dynamic-relations-unregistered.php',
            [
                9 => ['Call to an undefined method App\User::registeredMissing().'],
                10 => ['Access to an undefined property App\User::$registeredMissing.'],
            ],
        ];

        yield 'missing-model-interface' => [
            __DIR__ . '/data/missing-model-interface.php',
            [
                7  => ['Class MissingModelInterface\CalendarEvent implements unknown interface MissingModelInterface\MissingInterface.'],
                11 => ['Access to an undefined property MissingModelInterface\CalendarEvent::$id.'],
            ],
        ];

        yield [__DIR__ . '/data/http-client-multipart.php'];
        yield 'collection-subclass-templates' => [__DIR__ . '/../Type/data/collection-subclass-templates.php'];
        yield 'auth-guards' => [
            __DIR__ . '/data/auth-guards.php',
            [
                32 => ['Call to an undefined method App\CustomGuard|Illuminate\Auth\SessionGuard|Illuminate\Auth\TokenGuard::login().'],
                33 => ['Call to an undefined method App\CustomGuard|Illuminate\Auth\SessionGuard|Illuminate\Auth\TokenGuard::logout().'],
            ],
            true,
        ];

        yield 'scout-builder' => [
            __DIR__ . '/data/scout-builder.php',
            [
                9 => ['Result of method Illuminate\Database\Eloquent\Builder<App\SearchablePost>::searchable() (void) is used.'],
                14 => ['Result of method Illuminate\Database\Eloquent\Builder<App\SearchablePost>::unsearchable() (void) is used.'],
            ],
            true,
        ];

        yield 'relation-with-default' => [__DIR__ . '/../Type/data/relation-with-default.php'];
        yield 'relation-with-default-errors' => [
            __DIR__ . '/data/relation-with-default.php',
            [
                17 => ['Method RelationWithDefaultIntegration\Owner::missingDefault() should return Illuminate\Database\Eloquent\Relations\BelongsTo<RelationWithDefaultIntegration\Related, $this(RelationWithDefaultIntegration\Owner), RelationWithDefaultIntegration\Related> but returns Illuminate\Database\Eloquent\Relations\BelongsTo<RelationWithDefaultIntegration\Related, $this(RelationWithDefaultIntegration\Owner), RelationWithDefaultIntegration\Related|null>.'],
                23 => ['Method RelationWithDefaultIntegration\Owner::disabledDefault() should return Illuminate\Database\Eloquent\Relations\BelongsTo<RelationWithDefaultIntegration\Related, $this(RelationWithDefaultIntegration\Owner), RelationWithDefaultIntegration\Related> but returns Illuminate\Database\Eloquent\Relations\BelongsTo<RelationWithDefaultIntegration\Related, $this(RelationWithDefaultIntegration\Owner), RelationWithDefaultIntegration\Related|null>.'],
            ],
        ];

        yield 'relation-array-keys' => [
            __DIR__ . '/data/relation-array-keys.php',
            [
                16 => ['Parameter #1 $relations of function RelationArrayKeysIntegration\eagerUsers expects array<TKey of (int|string), (Closure(relation-of<App\User, TKey>): mixed)|string>, array{accounts: Closure(Illuminate\Database\Eloquent\Relations\BelongsTo): void, group: Closure(Illuminate\Database\Eloquent\Relations\HasMany): void} given.'],
            ],
        ];

        yield 'eloquent-where' => [
            __DIR__ . '/data/eloquent-where.php',
            [
                39 => ['Parameter #1 $column of method Illuminate\Database\Eloquent\Builder<App\User>::orWhere() expects array<int|model property of App\User, mixed>|(Closure(Illuminate\Database\Eloquent\Builder<App\User>): mixed)|Illuminate\Contracts\Database\Query\Expression|model property of App\User, static-Closure(Illuminate\Database\Query\Builder): Illuminate\Database\Query\Builder given.'],
                44 => ['Parameter #1 $column of method Illuminate\Database\Eloquent\Builder<App\User>::where() expects array<int|model property of App\User, mixed>|(Closure(Illuminate\Database\Eloquent\Builder<App\User>): mixed)|Illuminate\Contracts\Database\Query\Expression|model property of App\User, static-Closure(Illuminate\Database\Query\Builder): Illuminate\Database\Query\Builder given.'],
                45 => ['Parameter #1 $column of method Illuminate\Database\Eloquent\Builder<App\User>::firstWhere() expects array<int|model property of App\User, mixed>|(Closure(Illuminate\Database\Eloquent\Builder<App\User>): mixed)|Illuminate\Contracts\Database\Query\Expression|model property of App\User, static-Closure(Illuminate\Database\Query\Builder): Illuminate\Database\Query\Builder given.'],
                46 => ['Parameter #1 $column of method Illuminate\Database\Eloquent\Builder<App\User>::whereNot() expects array<int|model property of App\User, mixed>|(Closure(Illuminate\Database\Eloquent\Builder<App\User>): mixed)|Illuminate\Contracts\Database\Query\Expression|model property of App\User, static-Closure(Illuminate\Database\Query\Builder): Illuminate\Database\Query\Builder given.'],
                47 => ['Parameter #1 $column of method Illuminate\Database\Eloquent\Builder<App\User>::orWhereNot() expects array<int|model property of App\User, mixed>|(Closure(Illuminate\Database\Eloquent\Builder<App\User>): mixed)|Illuminate\Contracts\Database\Query\Expression|model property of App\User, static-Closure(Illuminate\Database\Query\Builder): Illuminate\Database\Query\Builder given.'],
                49 => ['Parameter #1 $column of method Illuminate\Database\Eloquent\Builder<App\User>::where() expects array<int|model property of App\User, mixed>|(Closure(Illuminate\Database\Query\Builder): mixed)|Illuminate\Contracts\Database\Query\Expression|model property of App\User, Closure(Illuminate\Database\Eloquent\Builder): Illuminate\Database\Eloquent\Builder given.'],
                50 => ['Parameter #1 $column of method Illuminate\Database\Eloquent\Builder<App\User>::firstWhere() expects array<int|model property of App\User, mixed>|(Closure(Illuminate\Database\Query\Builder): mixed)|Illuminate\Contracts\Database\Query\Expression|model property of App\User, Closure(Illuminate\Database\Eloquent\Builder): Illuminate\Database\Eloquent\Builder given.'],
                51 => ['Parameter #1 $column of method Illuminate\Database\Eloquent\Builder<App\User>::whereNot() expects array<int|model property of App\User, mixed>|(Closure(Illuminate\Database\Query\Builder): mixed)|Illuminate\Contracts\Database\Query\Expression|model property of App\User, Closure(Illuminate\Database\Eloquent\Builder): Illuminate\Database\Eloquent\Builder given.'],
                52 => ['Parameter #1 $column of method Illuminate\Database\Eloquent\Builder<App\User>::orWhereNot() expects array<int|model property of App\User, mixed>|(Closure(Illuminate\Database\Query\Builder): mixed)|Illuminate\Contracts\Database\Query\Expression|model property of App\User, Closure(Illuminate\Database\Eloquent\Builder): Illuminate\Database\Eloquent\Builder given.'],
                53 => ['Parameter #1 $column of method Illuminate\Database\Eloquent\Builder<App\User>::orWhere() expects array<int|model property of App\User, mixed>|(Closure(Illuminate\Database\Eloquent\Builder<App\User>): mixed)|Illuminate\Contracts\Database\Query\Expression|model property of App\User, static-Closure(int): void given.'],
            ],
        ];

        yield [__DIR__ . '/data/test-case-extension.php', [34 => ['Call to function method_exists() with $this(TestTestCase) and \'partialMock\' will always evaluate to true.']]];
        yield 'model-builder' => [__DIR__ . '/data/model-builder.php'];
        yield 'pagination-signatures' => [
            __DIR__ . '/data/pagination-signatures.php',
            [
                7 => ['Parameter #1 $perPage of method Illuminate\Database\Eloquent\Builder<App\User>::paginate() expects (Closure(int): (int|null))|int|null, Closure(string): 15 given.'],
                8 => ["Parameter #1 \$perPage of method Illuminate\Database\Eloquent\Builder<App\User>::paginate() expects (Closure(int): (int|null))|int|null, Closure(int): '15' given."],
            ],
        ];

        yield 'model-property-touch' => [
            __DIR__ . '/data/model-property-touch.php',
            [
                5 => ['Parameter #1 $column of method Illuminate\Database\Eloquent\Builder<App\User>::touch() expects array<int, model property of App\User>|model property of App\User|null, string given.'],
                6 => ['Parameter #1 $column of method Illuminate\Database\Eloquent\Builder<App\User>::touch() expects array<int, model property of App\User>|model property of App\User|null, array<int, string> given.'],
            ],
            true,
        ];

        yield 'model-property-fill' => [
            __DIR__ . '/data/model-property-fill.php',
            [
                10 => ['Parameter #1 $attributes of method Illuminate\Database\Eloquent\Model::fill() expects array<model property of App\User, mixed>, array<string, string> given.'],
                11 => ['Parameter #1 $attributes of method Illuminate\Database\Eloquent\Model::forceFill() expects array<model property of App\User, mixed>, array<string, string> given.'],
                30 => ['Parameter #1 $attributes of method Illuminate\Database\Eloquent\Model::fill() expects array<model property of static(ModelPropertyFill\FillOnModel), mixed>, array<string, string> given.'],
                31 => ['Parameter #1 $attributes of method Illuminate\Database\Eloquent\Model::forceFill() expects array<model property of static(ModelPropertyFill\FillOnModel), mixed>, array<string, string> given.'],
            ],
            true,
        ];

        yield 'model-property-fill-and-insert' => [
            __DIR__ . '/data/model-property-fill-and-insert.php',
            [
                5 => ['Parameter #1 $values of method Illuminate\Database\Eloquent\Builder<App\User>::fillAndInsert() expects array<int, array<model property of App\User, mixed>>, array<int, array<string, string>> given.'],
                6 => ['Parameter #1 $values of method Illuminate\Database\Eloquent\Builder<App\User>::fillAndInsertOrIgnore() expects array<int, array<model property of App\User, mixed>>, array<int, array<string, string>> given.'],
                7 => ['Parameter #1 $values of method Illuminate\Database\Eloquent\Builder<App\User>::fillAndInsertGetId() expects array<model property of App\User, mixed>, array<string, string> given.'],
                8 => ['Parameter #1 $values of method Illuminate\Database\Eloquent\Builder<App\User>::fillForInsert() expects array<int, array<model property of App\User, mixed>>, array<int, array<string, string>> given.'],
                9 => ['Parameter #1 $values of static method Illuminate\Database\Eloquent\Builder<static(App\User)>::fillAndInsert() expects array<int, array<model property of App\User, mixed>>, array<int, array<string, string>> given.'],
                18 => ['Parameter #1 $values of method Illuminate\Database\Eloquent\Builder<App\Account>::fillAndInsert() expects array<int, array<model property of App\Account, mixed>>, array<int, array<string, string>> given.'],
            ],
            true,
        ];

        yield 'model-date-column-casts' => [
            __DIR__ . '/data/model-date-column-casts.php',
            [
                19 => ['Property ModelDateColumnCasts\DateColumns::$created_at (DateTimeInterface|float|int|string|null) does not accept array<string, string>.'],
            ],
            true,
        ];

        yield 'model-property-increment-or-create' => [
            __DIR__ . '/data/model-property-increment-or-create.php',
            [
                5 => ['Parameter #1 $attributes of method Illuminate\Database\Eloquent\Builder<App\User>::incrementOrCreate() expects array<model property of App\User, mixed>, array<string, int> given.'],
                6 => ['Parameter #2 $column of method Illuminate\Database\Eloquent\Builder<App\User>::incrementOrCreate() expects model property of App\User, string given.'],
                7 => ['Parameter $extra of method Illuminate\Database\Eloquent\Builder<App\User>::incrementOrCreate() expects array<model property of App\User, mixed>, array<string, int> given.'],
            ],
            true,
        ];

        yield 'model-property-find-or' => [
            __DIR__ . '/data/model-property-find-or.php',
            [
                6 => ["Parameter #2 \$columns of method Illuminate\Database\Eloquent\Builder<App\User>::findSole() expects '*'|array<int, '*'|Illuminate\Contracts\Database\Query\Expression|model property of App\User>|Illuminate\Contracts\Database\Query\Expression|model property of App\User, array{'foo'} given."],
                7 => ["Parameter #2 \$columns of method Illuminate\Database\Eloquent\Builder<App\User>::findOr() expects '*'|array<int, '*'|Illuminate\Contracts\Database\Query\Expression|model property of App\User>|(Closure(): null)|Illuminate\Contracts\Database\Query\Expression|model property of App\User, array{'foo'} given."],
                8 => ["Parameter #2 \$columns of static method Illuminate\Database\Eloquent\Builder<static(App\User)>::findOr() expects '*'|array<int, '*'|Illuminate\Contracts\Database\Query\Expression|model property of App\User>|(Closure(): null)|Illuminate\Contracts\Database\Query\Expression|model property of App\User, array{'foo'} given."],
            ],
            true,
        ];

        yield 'model-property-upsert' => [
            __DIR__ . '/data/model-property-upsert.php',
            [
                6 => ['Parameter #1 $values of method Illuminate\Database\Eloquent\Builder<App\User>::upsert() expects array<int|model property of App\User, array<model property of App\User, mixed>|bool|float|int|object|string|null>, array<int, array<string, int>> given.'],
                7 => ['Parameter #2 $uniqueBy of method Illuminate\Database\Eloquent\Builder<App\User>::upsert() expects array<int, model property of App\User>|model property of App\User, string given.'],
                8 => ['Parameter #3 $update of method Illuminate\Database\Eloquent\Builder<App\User>::upsert() expects array<int, model property of App\User>, array<int, string> given.'],
                9 => ['Parameter #3 $update of method Illuminate\Database\Eloquent\Builder<App\User>::upsert() expects array<int|model property of App\User, mixed>|null, array<string, Illuminate\Contracts\Database\Query\Expression> given.'],
                10 => ['Parameter #2 $uniqueBy of method Illuminate\Database\Eloquent\Relations\HasOneOrMany<App\Account,App\User,Illuminate\Database\Eloquent\Collection<int, App\Account>>::upsert() expects array<int, model property of App\Account>|model property of App\Account, string given.'],
            ],
            true,
        ];

        yield 'model-property-with-attributes' => [
            __DIR__ . '/data/model-property-with-attributes.php',
            [
                5 => ['Parameter #1 $attributes of method Illuminate\Database\Eloquent\Builder<App\User>::withAttributes() expects array<model property of App\User, mixed>|Illuminate\Contracts\Database\Query\Expression|model property of App\User, array<string, int> given.'],
                6 => ['Parameter #1 $attributes of method Illuminate\Database\Eloquent\Builder<App\User>::withAttributes() expects array<model property of App\User, mixed>|Illuminate\Contracts\Database\Query\Expression|model property of App\User, string given.'],
            ],
            true,
        ];

        yield 'eager-load-closures' => [
            __DIR__ . '/data/eager-load-closures.php',
            [
                14 => ['Parameter #1 $relations of method Illuminate\Database\Eloquent\Builder<App\User>::with() expects array{accounts: Closure(Illuminate\Database\Eloquent\Relations\HasMany<App\Account, App\User>): mixed}, array{accounts: Closure(Illuminate\Database\Eloquent\Relations\BelongsTo): Illuminate\Database\Eloquent\Relations\BelongsTo} given.'],
                // Narrowing cannot be verified under a key that cannot be read.
                20 => ['Parameter #1 $relations of method Illuminate\Database\Eloquent\Builder<App\User>::with() expects array<array<mixed>|(Closure(Illuminate\Database\Eloquent\Relations\Relation<Illuminate\Database\Eloquent\Model, App\User>): mixed)|string>|string, non-empty-array<non-falsy-string, Closure(Illuminate\Database\Eloquent\Relations\HasMany): mixed> given.'],
                30 => ['Parameter #1 $relations of method Illuminate\Database\Eloquent\Model::load() expects array{accounts: Closure(Illuminate\Database\Eloquent\Relations\HasMany<App\Account, App\User>): mixed}, array{accounts: Closure(Illuminate\Database\Eloquent\Relations\BelongsTo): Illuminate\Database\Eloquent\Relations\BelongsTo} given.'],
            ],
        ];

        yield [__DIR__ . '/data/where-integer-in-raw.php'];
        yield [__DIR__ . '/data/model-properties.php'];

        if (laravel_version_compare('13.3.0', '>=')) {
            yield 'model-property-relation-increment-or-create' => [
                __DIR__ . '/data/model-property-relation-increment-or-create.php',
                [
                    5 => ['Parameter #2 $column of method Illuminate\Database\Eloquent\Relations\HasOneOrMany<App\Account,App\User,Illuminate\Database\Eloquent\Collection<int, App\Account>>::incrementOrCreate() expects model property of App\Account, string given.'],
                    6 => ['Parameter #1 $attributes of method Illuminate\Database\Eloquent\Relations\BelongsToMany<App\Role,App\User,Illuminate\Database\Eloquent\Relations\Pivot,string>::incrementOrCreate() expects array<model property of App\Role, mixed>, array<string, int> given.'],
                ],
                true,
            ];

            yield 'model-property-increment-each' => [
                __DIR__ . '/data/model-property-increment-each.php',
                [
                    5 => ['Parameter #1 $columns of method Illuminate\Database\Eloquent\Builder<App\User>::incrementEach() expects array<model property of App\User, float|int|numeric-string>, array{foo: 1} given.'],
                    7 => ['Parameter #2 $extra of method Illuminate\Database\Eloquent\Builder<App\User>::incrementEach() expects array<model property of App\User, mixed>, array<string, string> given.'],
                    10 => ['Parameter #1 $columns of method Illuminate\Database\Eloquent\Builder<App\User>::decrementEach() expects array<model property of App\User, float|int|numeric-string>, array{foo: 1} given.'],
                    12 => ['Parameter #2 $extra of method Illuminate\Database\Eloquent\Builder<App\User>::decrementEach() expects array<model property of App\User, mixed>, array<string, string> given.'],
                    15 => ['Parameter #1 $columns of method Illuminate\Database\Eloquent\Builder<App\Account>::incrementEach() expects array<model property of App\Account, float|int|numeric-string>, array{foo: 1} given.'],
                    16 => ['Parameter #1 $columns of method Illuminate\Database\Eloquent\Builder<App\Account>::decrementEach() expects array<model property of App\Account, float|int|numeric-string>, array{foo: 1} given.'],
                ],
            ];
        }

        yield 'model-property-cast-writes' => [
            __DIR__ . '/data/model-property-cast-writes.php',
            [
                10 => ['Property App\\User::$int (int|numeric-string) does not accept \'abc\'.'],
                11 => ['Property App\\User::$blocked (0|1|\'0\'|\'1\'|bool) does not accept \'yes\'.'],
                12 => ['Property App\\Address::$custom_foreign_id_for_name (int<0, max>) does not accept \'5\'.'],
            ],
            true,
        ];

        yield [__DIR__ . '/data/model-factories.php'];
        yield [__DIR__ . '/data/blade-view.php'];

        yield [
            __DIR__ . '/data/view-string-signatures.php',
            [
                17 => ['Parameter #1 $view of method Illuminate\Contracts\View\Factory::make() expects view-string, string given.'],
                23 => ['Parameter #2 $view of method Illuminate\Routing\Router::view() expects view-string, string given.'],
                29 => ['Parameter #1 $view of method Illuminate\Notifications\Messages\MailMessage::view() expects array<view-string>|view-string, string given.'],
                31 => ['Parameter #1 $view of method Illuminate\Notifications\Messages\MailMessage::markdown() expects view-string, string given.'],
                38 => ['Parameter #1 $value of method Illuminate\Testing\TestResponse<Illuminate\Http\Response>::assertViewIs() expects view-string, string given.'],
                52 => ['Parameter #1 $view of method ViewStringSignatures\UsesInteractsWithViews::view() expects view-string, string given.'],
                59 => ['Parameter #1 $view of static method Illuminate\View\Factory::make() expects view-string, string given.'],
                65 => ['Parameter #2 $view of static method Illuminate\Routing\Router::view() expects view-string, string given.'],
                71 => ['Parameter #1 $textView of method Illuminate\Notifications\Messages\MailMessage::text() expects view-string, string given.'],
                77 => ['Parameter #1 $textView of method Illuminate\Mail\Mailable::text() expects view-string, string given.'],
            ],
        ];

        yield [__DIR__ . '/data/helpers.php'];
        yield [__DIR__ . '/data/facades.php'];
        yield [__DIR__ . '/data/facade-static-call.php', [9 => ['Static call to instance method App\Facades\Importer::facadeMethod().']]];
        yield 'macro-call-forms' => [__DIR__ . '/data/macro-call-forms.php', [33 => ['Static call to instance method Illuminate\Support\Collection<(int|string),mixed>::plainClosureMacro().']], true];
        yield 'static-model-macro' => [__DIR__ . '/data/static-model-macro.php', [11 => ['Static call to instance method App\PostBuilder::modelBoundMacro().']], true];

        yield 'force-create-quietly' => [
            __DIR__ . '/data/model-property-force-create-quietly.php',
            [
                5 => ['Parameter #1 $attributes of method Illuminate\Database\Eloquent\Builder<App\User>::forceCreateQuietly() expects array<model property of App\User, mixed>, array<string, string> given.'],
                9 => ['Parameter #1 $attributes of static method Illuminate\Database\Eloquent\Builder<static(App\User)>::forceCreateQuietly() expects array<model property of App\User, mixed>, array<string, string> given.'],
            ],
        ];

        yield 'chunk-by-id' => [
            __DIR__ . '/data/model-property-chunk-by-id.php',
            [
                6 => ['Parameter #3 $column of method Illuminate\Database\Eloquent\Builder<App\User>::chunkById() expects model property of App\User|null, string given.'],
                7 => ['Parameter #3 $column of method Illuminate\Database\Eloquent\Builder<App\User>::chunkByIdDesc() expects model property of App\User|null, string given.'],
                8 => ['Parameter #3 $column of method Illuminate\Database\Eloquent\Builder<App\User>::eachById() expects model property of App\User|null, string given.'],
                9 => ['Parameter #2 $column of method Illuminate\Database\Eloquent\Builder<App\User>::lazyById() expects model property of App\User|null, string given.'],
                10 => ['Parameter #2 $column of method Illuminate\Database\Eloquent\Builder<App\User>::lazyByIdDesc() expects model property of App\User|null, string given.'],
                11 => ['Parameter #3 $column of static method Illuminate\Database\Eloquent\Builder<static(App\User)>::chunkById() expects model property of App\User|null, string given.'],
                12 => ['Parameter #3 $column of method Illuminate\Database\Eloquent\Builder<App\Account>::chunkById() expects model property of App\Account|null, string given.'],
                13 => ['Parameter #3 $column of method Illuminate\Database\Eloquent\Relations\BelongsToMany<App\Role,App\User,Illuminate\Database\Eloquent\Relations\Pivot,string>::chunkById() expects model property of App\Role|null, string given.'],
                14 => ['Parameter #3 $column of method Illuminate\Database\Eloquent\Relations\BelongsToMany<App\Role,App\User,Illuminate\Database\Eloquent\Relations\Pivot,string>::eachById() expects model property of App\Role|null, string given.'],
                15 => ['Parameter #2 $column of method Illuminate\Database\Eloquent\Relations\BelongsToMany<App\Role,App\User,Illuminate\Database\Eloquent\Relations\Pivot,string>::lazyById() expects model property of App\Role|null, string given.'],
                16 => ['Parameter #3 $column of method Illuminate\Database\Eloquent\Relations\HasOneOrManyThrough<App\Transaction,App\Account,App\User,Illuminate\Database\Eloquent\Collection<int, App\Transaction>>::chunkById() expects model property of App\Transaction|null, string given.'],
                17 => ['Parameter #3 $column of method Illuminate\Database\Eloquent\Relations\HasOneOrManyThrough<App\Transaction,App\Account,App\User,Illuminate\Database\Eloquent\Collection<int, App\Transaction>>::eachById() expects model property of App\Transaction|null, string given.'],
            ],
            true,
        ];

        yield 'model-save-options' => [
            __DIR__ . '/data/model-save-options.php',
            [
                5 => ['Parameter #1 $options of method Illuminate\Database\Eloquent\Model::save() expects array{touch?: bool|null}, array{touch: \'no\'} given.'],
            ],
        ];

        // Managers returning a contract only expose the contract's methods.
        yield [
            __DIR__ . '/data/managers.php',
            [54 => ['Call to an undefined method IntegrationManagers\ContractManager::notInContract().']],
        ];

        yield [
            __DIR__ . '/data/model-property-builder.php',
            [
                15 => ['Parameter #1 $column of method Illuminate\Database\Eloquent\Builder<App\User>::firstWhere() expects array<int|model property of App\User, mixed>|(Closure(Illuminate\Database\Query\Builder): mixed)|Illuminate\Contracts\Database\Query\Expression|model property of App\User, \'foo\' given.'],
                16 => ['Parameter #1 $column of method Illuminate\Database\Eloquent\Builder<App\User>::firstWhere() expects array<int|model property of App\User, mixed>|(Closure(Illuminate\Database\Query\Builder): mixed)|Illuminate\Contracts\Database\Query\Expression|model property of App\User, \'id\'|\'unionNotExisting\' given.'],
                17 => ['Parameter #1 $column of method Illuminate\Database\Eloquent\Builder<App\User>::where() expects array<int|model property of App\User, mixed>|(Closure(Illuminate\Database\Query\Builder): mixed)|Illuminate\Contracts\Database\Query\Expression|model property of App\User, \'foo\' given.'],
                19 => ['Parameter #1 $column of method Illuminate\Database\Eloquent\Builder<App\User>::where() expects array<int|model property of App\User, mixed>|(Closure(Illuminate\Database\Query\Builder): mixed)|Illuminate\Contracts\Database\Query\Expression|model property of App\User, \'foo\' given.'],
                20 => ['Parameter #1 $column of method Illuminate\Database\Eloquent\Builder<static(App\User)>::where() expects array<int|model property of App\User, mixed>|(Closure(Illuminate\Database\Query\Builder): mixed)|Illuminate\Contracts\Database\Query\Expression|model property of App\User, \'foo\' given.'],
                24 => ['Parameter #1 $column of method Illuminate\Database\Eloquent\Builder<App\User>::where() expects array<int|model property of App\User, mixed>|(Closure(Illuminate\Database\Query\Builder): mixed)|Illuminate\Contracts\Database\Query\Expression|model property of App\User, string given.'],
                25 => ['Parameter #1 $column of method Illuminate\Database\Eloquent\Builder<App\User>::orWhere() expects array<int|model property of App\User, mixed>|(Closure(Illuminate\Database\Query\Builder): mixed)|Illuminate\Contracts\Database\Query\Expression|model property of App\User, \'foo\' given.'],
                26 => ['Parameter #1 $column of method Illuminate\Database\Eloquent\Builder<App\User>::orWhere() expects array<int|model property of App\User, mixed>|(Closure(Illuminate\Database\Query\Builder): mixed)|Illuminate\Contracts\Database\Query\Expression|model property of App\User, \'foo\' given.'],
                27 => ['Parameter #1 $column of method Illuminate\Database\Eloquent\Builder<App\User>::orWhere() expects array<int|model property of App\User, mixed>|(Closure(Illuminate\Database\Eloquent\Builder<App\User>): mixed)|Illuminate\Contracts\Database\Query\Expression|model property of App\User, array{foo: \'foo\'} given.'],
                30 => ['Parameter #1 $column of method Illuminate\Database\Eloquent\Builder<App\User>::value() expects Illuminate\Contracts\Database\Query\Expression|model property of App\User, string given.'],
                35 => ['Parameter #1 $columns of method Illuminate\Database\Eloquent\Builder<App\User>::first() expects \'*\'|array<int, \'*\'|Illuminate\Contracts\Database\Query\Expression|model property of App\User>|Illuminate\Contracts\Database\Query\Expression|model property of App\User, array{\'foo\', \'bar\'} given.'],
                36 => ['Parameter #1 $columns of method Illuminate\Database\Eloquent\Builder<App\User>::first() expects \'*\'|array<int, \'*\'|Illuminate\Contracts\Database\Query\Expression|model property of App\User>|Illuminate\Contracts\Database\Query\Expression|model property of App\User, \'foo\' given.'],
                39 => ['Parameter #1 $column of method Illuminate\Database\Eloquent\Builder<App\User>::where() expects array<int|model property of App\User, mixed>|(Closure(Illuminate\Database\Query\Builder): mixed)|Illuminate\Contracts\Database\Query\Expression|model property of App\User, \'roles.foo\' given.'],
                45 => ['Parameter #1 $column of method Illuminate\Database\Eloquent\Builder<App\FooThread>::where() expects array<int|model property of App\FooThread, mixed>|(Closure(Illuminate\Database\Query\Builder): mixed)|Illuminate\Contracts\Database\Query\Expression|model property of App\FooThread, \'private.threads.bar\' given.'],
                50 => ['Parameter #1 $attributes of method Illuminate\Database\Eloquent\Builder<App\User>::createQuietly() expects array<model property of App\User, mixed>, array<string, string> given.'],
                55 => ['Parameter #1 $column of method Illuminate\Database\Eloquent\Builder<App\Account>::where() expects array<int|model property of App\Account, mixed>|(Closure(Illuminate\Database\Query\Builder): mixed)|Illuminate\Contracts\Database\Query\Expression|model property of App\Account, \'foo\' given.'],
            ],
        ];

        yield [
            __DIR__ . '/data/model-property-dynamic-where.php',
            [
                12 => ['Call to an undefined static method App\User::whereBogusColumn().'],
                18 => ['Call to an undefined static method App\Team::whereBogusColumn().'],
            ],
            true,
        ];

        yield 'model-property-accessory-strings' => [
            __DIR__ . '/data/model-property-accessory-strings.php',
            [
                23 => ['Parameter #1 $column of method Illuminate\Database\Eloquent\Builder<App\User>::where() expects array<int|model property of App\User, mixed>|(Closure(Illuminate\Database\Query\Builder): mixed)|Illuminate\Contracts\Database\Query\Expression|model property of App\User, \'users.foo\' given.'],
                24 => ['Parameter #1 $column of method Illuminate\Database\Eloquent\Builder<App\User>::where() expects array<int|model property of App\User, mixed>|(Closure(Illuminate\Database\Query\Builder): mixed)|Illuminate\Contracts\Database\Query\Expression|model property of App\User, \'foo\' given.'],
                34 => ['Parameter #1 $attributes of method Illuminate\Database\Eloquent\Model::fill() expects array<model property of App\User, mixed>, array<string, mixed> given.'],
            ],
            true,
        ];

        yield 'model-property-qualify-column' => [
            __DIR__ . '/data/model-property-qualify-column.php',
            [
                16 => ['Parameter #1 $column of method Illuminate\Database\Eloquent\Builder<App\User>::qualifyColumn() expects \'*\'|Illuminate\Contracts\Database\Query\Expression|model property of App\User, \'foo\' given.'],
                17 => ['Parameter #1 $columns of method Illuminate\Database\Eloquent\Builder<App\User>::qualifyColumns() expects array<\'*\'|model property of App\User>|Illuminate\Contracts\Database\Query\Expression, array{\'*\', \'foo\'} given.'],
                21 => ['Parameter #1 $columns of method Illuminate\Database\Eloquent\Builder<App\User>::qualifyColumns() expects array<\'*\'|model property of App\User>|Illuminate\Contracts\Database\Query\Expression, array{\'foo\'} given.'],
                22 => ['Parameter #1 $column of method Illuminate\Database\Eloquent\Builder<App\Account>::qualifyColumn() expects \'*\'|Illuminate\Contracts\Database\Query\Expression|model property of App\Account, \'foo\' given.'],
            ],
            true,
        ];

        yield 'model-property-attribute-methods' => [
            __DIR__ . '/data/model-property-attribute-methods.php',
            [
                10 => ['Parameter #1 $attributes of method Illuminate\Database\Eloquent\Model::updateOrFail() expects array<model property of App\User, mixed>, array<string, string> given.'],
                11 => ['Parameter #1 $attributes of method Illuminate\Database\Eloquent\Model::updateQuietly() expects array<model property of App\User, mixed>, array<string, string> given.'],
                12 => ['Parameter #1 $attributes of method Illuminate\Database\Eloquent\Model::isDirty() expects array<model property of App\User>|model property of App\User|null, string given.'],
                13 => ['Parameter #1 $attributes of method Illuminate\Database\Eloquent\Model::isClean() expects array<model property of App\User>|model property of App\User|null, array<int, string> given.'],
                14 => ['Parameter #1 $attributes of method Illuminate\Database\Eloquent\Model::wasChanged() expects array<model property of App\User>|model property of App\User|null, string given.'],
                15 => ['Parameter #1 $key of method Illuminate\Database\Eloquent\Model::getAttribute() expects model property of App\User, string given.'],
                16 => ['Parameter #1 $key of method Illuminate\Database\Eloquent\Model::setAttribute() expects model property of App\User, string given.'],
            ],
            true,
        ];

        yield 'model-property-plain-model' => [
            __DIR__ . '/data/model-property-plain-model.php',
            [
                29 => ['Parameter #1 $key of method Illuminate\\Database\\Eloquent\\Model::getAttribute() expects model property of static(ModelPropertyPlainModel\\BaseModel), string given.'],
                35 => ['Parameter #1 $key of method Illuminate\\Database\\Eloquent\\Model::getAttribute() expects model property of App\\User, string given.'],
                36 => ['Parameter #1 $key of method Illuminate\\Database\\Eloquent\\Model::setAttribute() expects model property of App\\User, string given.'],
                53 => ['Parameter #1 $key of method Illuminate\\Database\\Eloquent\\Model::getAttribute() expects model property of static(ModelPropertyPlainModel\\DocumentedModel), string given.'],
            ],
            true,
        ];

        yield [
            __DIR__ . '/data/model-property-model.php',
            [
                11 => ['Parameter #1 $attributes of method Illuminate\Database\Eloquent\Model::update() expects array<model property of static(ModelPropertyModel\ModelPropertyOnModel), mixed>, array<string, string> given.'],
                18 => ['Parameter #1 $attributes of method Illuminate\Database\Eloquent\Model::update() expects array<model property of App\Account|model property of App\User, mixed>, array<string, string> given.'],
                25 => ['Parameter #1 $attributes of method Illuminate\Database\Eloquent\Model::update() expects array<model property of App\Account|App\User, mixed>, array<string, string> given.'],
                49 => ['Parameter #1 $property of method ModelPropertyModel\ModelPropertyCustomMethods::foo() expects model property of App\User, string given.'],
                68 => ['Parameter #1 $property of method ModelPropertyModel\ModelPropertyCustomMethodsInNormalClass::foo() expects model property of App\User, string given.'],
                94 => ['Parameter #1 $userModelProperty of function ModelPropertyModel\acceptsUserProperty expects model property of App\User, model property of App\Account given.'],
                107 => ['Parameter #1 $accountModelProperty of function ModelPropertyModel\acceptsUserOrAccountProperty expects model property of App\Account|App\User, string given.'],
            ],
        ];

        yield 'factory-properties' => [
            __DIR__ . '/data/model-property-model-factory.php',
            [
                7 => ['Parameter #1 $attributes of method Illuminate\Database\Eloquent\Factories\Factory<App\User>::createOne() expects array<model property of App\User, mixed>|(callable(array<string, mixed>): array<string, mixed>), array{foo: \'bar\'} given.'],
                8 => ['Parameter #1 $attributes of method Illuminate\Database\Eloquent\Factories\Factory<App\User>::createQuietly() expects array<model property of App\User, mixed>|(callable(array<string, mixed>): array<string, mixed>), array{foo: \'bar\'} given.'],
            ],
            true,
        ];

        if (laravel_version_compare('13.33.0', '>=')) {
            yield 'belongs-to-many-quiet' => [
                __DIR__ . '/data/model-property-belongs-to-many-quiet.php',
                [
                    4 => ['Parameter #1 $attributes of method Illuminate\Database\Eloquent\Relations\BelongsToMany<App\Role,App\User,Illuminate\Database\Eloquent\Relations\Pivot,string>::createQuietly() expects array<model property of App\Role, mixed>, array<string, string> given.'],
                    5 => ['Parameter #1 $records of method Illuminate\Database\Eloquent\Relations\BelongsToMany<App\Role,App\User,Illuminate\Database\Eloquent\Relations\Pivot,string>::createManyQuietly() expects iterable<array<model property of App\Role, mixed>>, array<int, array<string, string>> given.'],
                ],
            ];
        }

        if (laravel_version_compare('13.39.0', '>=')) {
            yield 'belongs-to-many-force-restore' => [
                __DIR__ . '/data/model-property-belongs-to-many-force-restore.php',
                [
                    4 => ['Parameter #1 $attributes of method Illuminate\Database\Eloquent\Relations\BelongsToMany<App\Role,App\User,Illuminate\Database\Eloquent\Relations\Pivot,string>::forceCreate() expects array<model property of App\Role, mixed>, array<string, string> given.'],
                    5 => ['Parameter #1 $attributes of method Illuminate\Database\Eloquent\Relations\BelongsToMany<App\Role,App\User,Illuminate\Database\Eloquent\Relations\Pivot,string>::forceCreateQuietly() expects array<model property of App\Role, mixed>, array<string, string> given.'],
                    6 => ['Parameter #1 $attributes of method Illuminate\Database\Eloquent\Relations\BelongsToMany<App\Role,App\User,Illuminate\Database\Eloquent\Relations\Pivot,string>::restoreOrCreate() expects array<model property of App\Role, mixed>, array<string, string> given.'],
                    7 => ['Parameter #2 $values of method Illuminate\Database\Eloquent\Relations\BelongsToMany<App\Role,App\User,Illuminate\Database\Eloquent\Relations\Pivot,string>::restoreOrCreate() expects array<model property of App\Role, mixed>|(Closure(): array<string, mixed>), array{missing: \'value\'} given.'],
                    8 => ['Parameter #2 $values of method Illuminate\Database\Eloquent\Relations\BelongsToMany<App\Role,App\User,Illuminate\Database\Eloquent\Relations\Pivot,string>::restoreOrCreate() expects array<model property of App\Role, mixed>|(Closure(): array<string, mixed>), Closure(): array{missing: \'value\'} given.'],
                    9 => ['Parameter #1 $attributes of method Illuminate\Database\Eloquent\Relations\BelongsToMany<App\Role,App\User,Illuminate\Database\Eloquent\Relations\Pivot,string>::createOrRestore() expects array<model property of App\Role, mixed>, array<string, string> given.'],
                    10 => ['Parameter #2 $values of method Illuminate\Database\Eloquent\Relations\BelongsToMany<App\Role,App\User,Illuminate\Database\Eloquent\Relations\Pivot,string>::createOrRestore() expects array<model property of App\Role, mixed>|(Closure(): array<string, mixed>), array{missing: \'value\'} given.'],
                    11 => ['Parameter #2 $values of method Illuminate\Database\Eloquent\Relations\BelongsToMany<App\Role,App\User,Illuminate\Database\Eloquent\Relations\Pivot,string>::createOrRestore() expects array<model property of App\Role, mixed>|(Closure(): array<string, mixed>), Closure(): array{missing: \'value\'} given.'],
                ],
            ];
        }

        yield 'belongs-to-many-properties' => [
            __DIR__ . '/data/model-property-belongs-to-many.php',
            [
                4 => ['Parameter #2 $columns of method Illuminate\Database\Eloquent\Relations\BelongsToMany<App\Role,App\User,Illuminate\Database\Eloquent\Relations\Pivot,string>::findSole() expects array<int, \'*\'|model property of App\Role>, array{\'foo\'} given.'],
                5 => ['Parameter #2 $columns of method Illuminate\Database\Eloquent\Relations\BelongsToMany<App\Role,App\User,Illuminate\Database\Eloquent\Relations\Pivot,string>::findOr() expects \'*\'|array<int, \'*\'|model property of App\Role>|(Closure(): null)|model property of App\Role, array{\'foo\'} given.'],
                6 => ['Parameter #2 $columns of method Illuminate\Database\Eloquent\Relations\BelongsToMany<App\Role,App\User,Illuminate\Database\Eloquent\Relations\Pivot,string>::findOr() expects \'*\'|array<int, \'*\'|model property of App\Role>|(Closure(): null)|model property of App\Role, \'foo\' given.'],
                7 => ['Parameter #1 $columns of method Illuminate\Database\Eloquent\Relations\BelongsToMany<App\Role,App\User,Illuminate\Database\Eloquent\Relations\Pivot,string>::firstOr() expects (Closure(): null)|list<\'*\'|model property of App\Role>, array{\'foo\'} given.'],
                8 => ['Parameter #1 $records of method Illuminate\Database\Eloquent\Relations\BelongsToMany<App\Role,App\User,Illuminate\Database\Eloquent\Relations\Pivot,string>::createMany() expects iterable<array<model property of App\Role, mixed>>, array<int, array<string, string>> given.'],
            ],
            true,
        ];

        yield [
            __DIR__ . '/data/model-property-relation.php',
            [
                4 => ['Parameter #1 $column of method Illuminate\Database\Eloquent\Builder<App\Account>::where() expects array<int|model property of App\Account, mixed>|(Closure(Illuminate\Database\Query\Builder): mixed)|Illuminate\Contracts\Database\Query\Expression|model property of App\Account, \'foo\' given.'],
                5 => ['Parameter #1 $attributes of method Illuminate\Database\Eloquent\Relations\HasOneOrMany<App\Account,App\User,Illuminate\Database\Eloquent\Collection<int, App\Account>>::create() expects array<model property of App\Account, mixed>, array<string, string> given.'],
                6 => ['Parameter #1 $attributes of method Illuminate\Database\Eloquent\Relations\HasOneOrMany<App\Account,App\User,Illuminate\Database\Eloquent\Collection<int, App\Account>>::firstOrNew() expects array<model property of App\Account, mixed>, array<string, string> given.'],
                7 => ['Parameter #1 $attributes of method Illuminate\Database\Eloquent\Relations\HasOneOrMany<App\Account,App\User,Illuminate\Database\Eloquent\Collection<int, App\Account>>::firstOrCreate() expects array<model property of App\Account, mixed>, array<string, string> given.'],
                8 => ['Parameter #1 $attributes of method Illuminate\Database\Eloquent\Relations\HasOneOrMany<App\Account,App\User,Illuminate\Database\Eloquent\Collection<int, App\Account>>::updateOrCreate() expects array<model property of App\Account, mixed>, array<string, string> given.'],
                10 => ['Parameter #1 $column of method Illuminate\Database\Eloquent\Builder<App\Post>::where() expects array<int|model property of App\Post, mixed>|(Closure(Illuminate\Database\Query\Builder): mixed)|Illuminate\Contracts\Database\Query\Expression|model property of App\Post, \'foo\' given.'],
                12 => ['Parameter #1 $attributes of method Illuminate\Database\Eloquent\Relations\HasOneOrMany<App\Account,App\User,Illuminate\Database\Eloquent\Collection<int, App\Account>>::createOrFirst() expects array<model property of App\Account, mixed>, array<string, string> given.'],
            ],
        ];

        yield 'relation-create-variants' => [
            __DIR__ . '/data/model-property-relation-create-variants.php',
            [
                4 => ['Parameter #1 $attributes of method Illuminate\Database\Eloquent\Relations\HasOneOrMany<App\Account,App\User,Illuminate\Database\Eloquent\Collection<int, App\Account>>::createQuietly() expects array<model property of App\Account, mixed>, array<string, string> given.'],
                5 => ['Parameter #1 $attributes of method Illuminate\Database\Eloquent\Relations\HasOneOrMany<App\Account,App\User,Illuminate\Database\Eloquent\Collection<int, App\Account>>::forceCreate() expects array<model property of App\Account, mixed>, array<string, string> given.'],
                6 => ['Parameter #1 $attributes of method Illuminate\Database\Eloquent\Relations\HasOneOrMany<App\Account,App\User,Illuminate\Database\Eloquent\Collection<int, App\Account>>::forceCreateQuietly() expects array<model property of App\Account, mixed>, array<string, string> given.'],
                7 => ['Parameter #1 $records of method Illuminate\Database\Eloquent\Relations\HasOneOrMany<App\Account,App\User,Illuminate\Database\Eloquent\Collection<int, App\Account>>::createManyQuietly() expects iterable<array<model property of App\Account, mixed>>, array<int, array<string, string>> given.'],
                8 => ['Parameter #1 $records of method Illuminate\Database\Eloquent\Relations\HasOneOrMany<App\Account,App\User,Illuminate\Database\Eloquent\Collection<int, App\Account>>::forceCreateMany() expects iterable<array<model property of App\Account, mixed>>, array<int, array<string, string>> given.'],
                9 => ['Parameter #1 $records of method Illuminate\Database\Eloquent\Relations\HasOneOrMany<App\Account,App\User,Illuminate\Database\Eloquent\Collection<int, App\Account>>::forceCreateManyQuietly() expects iterable<array<model property of App\Account, mixed>>, array<int, array<string, string>> given.'],
            ],
        ];

        yield [
            __DIR__ . '/data/model-property-static-call.php',
            [
                10 => ['Parameter #1 $attributes of static method Illuminate\Database\Eloquent\Builder<static(App\User)>::create() expects array<model property of App\User, mixed>, array<string, string> given.'],
                14 => ['Parameter #1 $attributes of static method Illuminate\Database\Eloquent\Builder<static(App\User)>::create() expects array<model property of App\User, mixed>, array<string, string> given.'],
                26 => ['Parameter #1 $attributes of static method Illuminate\Database\Eloquent\Builder<static(ModelPropertyStaticCall\ModelPropertyStaticCallsInClass)>::create() expects array<model property of static(ModelPropertyStaticCall\ModelPropertyStaticCallsInClass), mixed>, array<string, string> given.'],
                34 => ['Parameter #1 $attributes of static method Illuminate\Database\Eloquent\Builder<static(ModelPropertyStaticCall\ModelPropertyStaticCallsInClass)>::create() expects array<model property of static(ModelPropertyStaticCall\ModelPropertyStaticCallsInClass), mixed>, array<string, string> given.'],
            ],
        ];

        yield 'view-string-content' => [
            __DIR__ . '/data/view-string-content.php',
            [
                10 => ['Parameter $view of class Illuminate\Mail\Mailables\Content constructor expects view-string|null, string given.'],
                11 => ['Parameter $html of class Illuminate\Mail\Mailables\Content constructor expects view-string|null, string given.'],
                12 => ['Parameter $text of class Illuminate\Mail\Mailables\Content constructor expects view-string|null, string given.'],
                13 => ['Parameter $markdown of class Illuminate\Mail\Mailables\Content constructor expects view-string|null, string given.'],
                14 => [
                    'Parameter #1 $view of class Illuminate\Mail\Mailables\Content constructor expects view-string|null, string given.',
                    'Parameter #2 $html of class Illuminate\Mail\Mailables\Content constructor expects view-string|null, string given.',
                    'Parameter #3 $text of class Illuminate\Mail\Mailables\Content constructor expects view-string|null, string given.',
                    'Parameter #4 $markdown of class Illuminate\Mail\Mailables\Content constructor expects view-string|null, string given.',
                ],
                15 => ['Parameter $view of class Illuminate\Mail\Mailables\Content constructor expects view-string|null, string given.'],
                28 => [
                    'Parameter $html of class Illuminate\Mail\Mailables\Content constructor expects view-string|null, string|null given.',
                    'Parameter $markdown of class Illuminate\Mail\Mailables\Content constructor expects view-string|null, string|null given.',
                    'Parameter $text of class Illuminate\Mail\Mailables\Content constructor expects view-string|null, string|null given.',
                    'Parameter $view of class Illuminate\Mail\Mailables\Content constructor expects view-string|null, string|null given.',
                ],
                29 => ['Parameter $view of class Illuminate\Mail\Mailables\Content constructor expects view-string|null, string given.'],
                30 => ['Parameter $text of class Illuminate\Mail\Mailables\Content constructor expects view-string|null, string given.'],
            ],
        ];

        yield 'collection-lookup-keys' => [
            __DIR__ . '/data/collection-lookup-keys.php',
            [
                92  => ['Parameter #1 $key of method Illuminate\Support\Collection<int<0, max>,string>::get() expects int<0, max>|null, string given.'],
                93  => ['Parameter #1 $key of method Illuminate\Support\Collection<int<0, max>,string>::has() expects array<int<0, max>>|int<0, max>, array<int, string> given.'],
                94  => ['Parameter #1 $key of method Illuminate\Support\Collection<int<0, max>,string>::hasAny() expects array<int<0, max>>|int<0, max>, string given.'],
                95  => ['Parameter #1 $keys of method Illuminate\Support\Collection<int<0, max>,string>::only() expects array<int<0, max>>|Illuminate\Support\Enumerable<(int|string), int<0, max>>|string|null, array{\'a\'} given.'],
                96  => ['Parameter #1 $keys of method Illuminate\Support\Collection<int<0, max>,string>::except() expects array<int<0, max>>|Illuminate\Support\Enumerable<(int|string), int<0, max>>|string, array{\'a\'} given.'],
                97  => ['Parameter #1 $key of method Illuminate\Support\Collection<int<0, max>,string>::get() expects int<0, max>|null, int given.'],
                98  => ['Parameter #1 $key of method Illuminate\Support\Collection<string,string>::get() expects \'x\'|\'y\'|null, int given.'],
                99  => ['Parameter #1 $key of method Illuminate\Support\Collection<string,string>::get() expects \'x\'|\'y\'|null, string given.'],
                100 => ['Parameter #1 $key of method Illuminate\Support\Collection<string,string>::has() expects \'x\'|\'y\'|array<\'x\'|\'y\'>, array<int, string> given.'],
                101 => ['Parameter #1 $key of method Illuminate\Support\LazyCollection<int<0, max>,string>::get() expects int<0, max>|null, string given.'],
                104 => ['Parameter #1 $key of method Illuminate\Support\Collection<int<0, max>,string>::put() expects int<0, max>, int given.'],
                105 => ['Parameter #1 $key of method Illuminate\Support\Collection<int<0, max>,string>::pull() expects int<0, max>, int given.'],
                123 => ['Parameter #2 $key of function CollectionLookupKeys\nameOf expects int<0, max>, string given.'],
            ],
            true,
        ];

        yield 'builder-of-type' => [
            __DIR__ . '/data/builder-of-type.php',
            [
                37 => ['Parameter #1 $accountQuery of method BuilderOfType\BuilderOfTypeTest::acceptsAccountBuilder() expects Illuminate\Database\Eloquent\Builder<App\Account>, Illuminate\Database\Eloquent\Builder<App\User> given.'],
                38 => ['Parameter #1 $userQuery of method BuilderOfType\BuilderOfTypeTest::acceptsUserBuilder() expects Illuminate\Database\Eloquent\Builder<App\User>, Illuminate\Database\Eloquent\Builder<App\Account> given.'],
                39 => ['Parameter #1 $userQuery of method BuilderOfType\BuilderOfTypeTest::acceptsUserBuilder() expects Illuminate\Database\Eloquent\Builder<App\User>, App\ChildTeamBuilder given.'],
            ],
        ];

        yield [
            __DIR__ . '/data/model-property-mutator-and-casting.php',
            [
                24 => ['Parameter #1 $lineOne of class ModelPropertyMutatorAndCasting\Address constructor expects string, mixed given.'],
                25 => ['Parameter #2 $lineTwo of class ModelPropertyMutatorAndCasting\Address constructor expects string, mixed given.'],
            ],
        ];
    }

    /**
     * @param array<int, array<int, string>>|null $expectedErrors
     *
     * @throws Throwable
     */
    #[DataProvider('dataIntegrationTests')]
    public function testIntegration(string $file, array|null $expectedErrors = null, bool $assertAllExpectedReported = false): void
    {
        $errors = $this->runAnalyse($file);

        if ($expectedErrors === null) {
            $this->assertNoErrors($errors);
        } else {
            if (count($expectedErrors) > 0) {
                $this->assertNotEmpty($errors);
            }

            $this->assertSameErrorMessages($file, $expectedErrors, $errors, $assertAllExpectedReported);
        }
    }

    /**
     * @see https://github.com/phpstan/phpstan-src/blob/c9772621c0bd6eab7e02fdaa03714bea239b372d/tests/PHPStan/Analyser/AnalyserIntegrationTest.php#L604-L622
     * @see https://github.com/phpstan/phpstan/discussions/6888#discussioncomment-2423613
     *
     * @param string[]|null $allAnalysedFiles
     *
     * @return Error[]
     *
     * @throws Throwable
     */
    private function runAnalyse(string $file, array|null $allAnalysedFiles = null): array
    {
        $file = $this->getFileHelper()->normalizePath($file);

        /** @var Analyser $analyser */
        $analyser = self::getContainer()->getByType(Analyser::class); // @phpstan-ignore-line

        /** @var FileHelper $fileHelper */
        $fileHelper = self::getContainer()->getByType(FileHelper::class);

        $errors = $analyser->analyse([$file], null, null, true, $allAnalysedFiles)->getErrors(); // @phpstan-ignore-line

        foreach ($errors as $error) {
            $this->assertSame($fileHelper->normalizePath($file), $error->getFilePath());
        }

        return $errors;
    }

    /**
     * @param array<int, array<int, string>> $expectedErrors
     * @param Error[]                        $errors
     */
    private function assertSameErrorMessages(string $file, array $expectedErrors, array $errors, bool $assertAllExpectedReported): void
    {
        foreach ($errors as $error) {
            $errorLine = $error->getLine() ?? 0;

            $this->assertArrayHasKey(
                $errorLine,
                $expectedErrors,
                sprintf('File %s has unexpected error "%s" at line %d.', $file, $error->getMessage(), $errorLine),
            );
            $this->assertContains(
                $error->getMessage(),
                $expectedErrors[$errorLine],
                sprintf("File %s has unexpected error \"%s\" at line %d.\n\nExpected \"%s\"", $file, $error->getMessage(), $errorLine, implode("\n\t", $expectedErrors[$errorLine])),
            );
        }

        // Opt-in, because an expectation that never fires otherwise still
        // passes, which makes a regression test for a silently skipped check
        // meaningless. Not enabled everywhere: some existing expectations in
        // this suite do not currently fire.
        if (! $assertAllExpectedReported) {
            return;
        }

        $reported = [];
        foreach ($errors as $error) {
            $reported[$error->getLine() ?? 0][] = $error->getMessage();
        }

        foreach ($expectedErrors as $line => $messages) {
            foreach ($messages as $message) {
                $this->assertContains(
                    $message,
                    $reported[$line] ?? [],
                    sprintf('File %s expected error "%s" at line %d, but it was not reported.', $file, $message, $line),
                );
            }
        }
    }

    /** @return string[] */
    public static function getAdditionalConfigFiles(): array
    {
        return [
            __DIR__ . '/../Type/data/config-model-property-type.neon',
        ];
    }
}
