<?php

declare(strict_types=1);

namespace Tests\Type;

use App\Account;
use App\User;
use CalebDW\PhpstanLaravel\Schema\ModelSchema;
use CalebDW\PhpstanLaravel\Schema\SchemaDependencyTracker;
use CalebDW\PhpstanLaravel\Support\ModelHelper;
use CalebDW\PhpstanLaravel\Types\GenericModelPropertyType;
use Illuminate\Database\Eloquent\Model;
use PHPStan\PhpDoc\TypeStringResolver;
use PHPStan\Testing\PHPStanTestCase;
use PHPStan\Type\Constant\ConstantStringType;
use PHPStan\Type\NeverType;
use PHPStan\Type\ObjectType;
use PHPStan\Type\StringType;
use PHPStan\Type\Type;
use PHPStan\Type\TypeCombinator;
use PHPStan\Type\UnionType;
use PHPStan\Type\VerbosityLevel;
use PHPUnit\Framework\Attributes\DataProvider;

use function array_map;
use function array_reverse;
use function implode;
use function is_string;
use function sprintf;

class GenericModelPropertyTypeTest extends PHPStanTestCase
{
    public function testBaseModelAcceptsAnyConstant(): void
    {
        $property = self::genericPropertyType(Model::class);
        $type     = new ConstantStringType('company_id');

        self::assertTrue($property->accepts($type, strictTypes: true)->yes());
        self::assertSame('Maybe', $property->isSuperTypeOf($type)->result->describe());
    }

    #[DataProvider('dataBaseModelAcceptance')]
    public function testBaseModelAcceptance(string $description, bool $accepted, string $superType): void
    {
        self::getContainer()->getByType(ModelSchema::class)->ensureInitialized();
        $property = self::genericPropertyType(Model::class);
        $type     = self::getContainer()->getByType(TypeStringResolver::class)->resolve($description);

        self::assertSame($accepted, $property->accepts($type, strictTypes: true)->yes());
        self::assertSame($superType, $property->isSuperTypeOf($type)->result->describe());
    }

    /** @return iterable<string, array{string, bool, string}> */
    public static function dataBaseModelAcceptance(): iterable
    {
        yield 'unknown constants' => ["'company_id'|'another_column'", true, 'Maybe'];
        yield 'alias' => ["'company_id as company'", true, 'Maybe'];
        yield 'known qualified column' => ["'users.name'", true, 'Maybe'];
        yield 'json path' => ["'company->name'", true, 'Maybe'];
        yield 'json path with a dot in a key' => ["'company->first.name'", true, 'Maybe'];
        yield 'known qualified json path' => ["'users.meta->first.name'", true, 'Maybe'];
        yield 'unknown qualified column' => ["'users.missing_column'", false, 'Maybe'];
        yield 'unknown qualified json path' => ["'users.missing_column->name'", false, 'Maybe'];
        yield 'unknown table' => ["'missing_table.name'", false, 'Maybe'];
        yield 'arbitrary string' => ['string', true, 'Maybe'];
        yield 'integer' => ['int', false, 'No'];
    }

    public function testConcreteModelUnionsStillRejectUnknownColumns(): void
    {
        $models   = TypeCombinator::union(new ObjectType(User::class), new ObjectType(Account::class));
        $type     = new ConstantStringType('missing_column');
        $property = self::genericPropertyType($models);

        self::assertFalse($property->accepts($type, strictTypes: true)->yes());
        self::assertTrue($property->isSuperTypeOf($type)->no());
    }

    #[DataProvider('dataStringAcceptance')]
    public function testStringAcceptance(string $description, bool $accepted, string $superType): void
    {
        $property = self::genericPropertyType(User::class);
        $type     = self::getContainer()->getByType(TypeStringResolver::class)->resolve($description);

        self::assertSame($accepted, $property->accepts($type, strictTypes: true)->yes());
        self::assertSame($superType, $property->isSuperTypeOf($type)->result->describe());
    }

    /** @return iterable<string, array{string, bool, string}> */
    public static function dataStringAcceptance(): iterable
    {
        foreach (['string', 'non-empty-string', 'non-falsy-string', 'numeric-string', 'lowercase-string', 'uppercase-string', 'literal-string', 'class-string'] as $type) {
            yield $type => [$type, true, 'Maybe'];
        }

        yield 'valid constant' => ["'name'", true, 'Yes'];
        yield 'invalid constant' => ["'foo'", false, 'No'];
        yield 'valid constant union' => ["'name'|'email'", true, 'Yes'];
        yield 'partly invalid constant union' => ["'name'|'foo'", false, 'Maybe'];
        yield 'json path' => ["'meta->notifications->email'", true, 'Yes'];
        yield 'aliased json path' => ["'meta->notifications as notifications'", true, 'Yes'];
        yield 'json path with an unknown column' => ["'foo->notifications'", false, 'No'];
        yield 'partly invalid json path union' => ["'meta->notifications'|'foo->notifications'", false, 'Maybe'];
        yield 'integer' => ['int', false, 'No'];
        yield 'nullable string' => ['string|null', false, 'Maybe'];
    }

    #[DataProvider('dataEquals')]
    public function testEquals(callable $types, bool $expected): void
    {
        [$left, $right] = $types();

        $this->assertSame($expected, $left->equals($right));
        $this->assertSame($expected, $right->equals($left));
    }

    /** @return iterable<array{callable(mixed): GenericModelPropertyType[], bool}> */
    public static function dataEquals(): iterable
    {
        yield [
            static fn () => [
                static::genericPropertyType(User::class),
                static::genericPropertyType(User::class),
            ],
            true,
        ];

        yield [
            static fn () => [
                static::genericPropertyType(User::class),
                static::genericPropertyType(Account::class),
            ],
            false,
        ];
    }

    /** @param class-string<Type> $expectedTypeClass */
    #[DataProvider('dataUnion')]
    public function testUnion(
        callable $types,
        string $expectedTypeClass,
        string $expectedTypeDescription,
    ): void {
        $types = $types();

        $actualType            = TypeCombinator::union(...$types);
        $actualTypeDescription = $actualType->describe(VerbosityLevel::precise());

        $this->assertSame(
            $expectedTypeDescription,
            $actualTypeDescription,
            sprintf('union(%s)', implode(', ', array_map(
                static fn (Type $type): string => $type->describe(VerbosityLevel::precise()),
                $types,
            ))),
        );

        $this->assertInstanceOf($expectedTypeClass, $actualType);
    }

    /** @param class-string<Type> $expectedTypeClass */
    #[DataProvider('dataUnion')]
    public function testUnionInversed(
        callable $types,
        string $expectedTypeClass,
        string $expectedTypeDescription,
    ): void {
        $types                 = array_reverse($types());
        $actualType            = TypeCombinator::union(...$types);
        $actualTypeDescription = $actualType->describe(VerbosityLevel::precise());

        $this->assertSame(
            $expectedTypeDescription,
            $actualTypeDescription,
            sprintf('union(%s)', implode(', ', array_map(
                static fn (Type $type): string => $type->describe(VerbosityLevel::precise()),
                $types,
            ))),
        );
        $this->assertInstanceOf($expectedTypeClass, $actualType);
    }

    /** @return iterable<array{callable(mixed): Type[], class-string<Type>, string}> */
    public static function dataUnion(): iterable
    {
        yield [
            static fn () => [
                static::genericPropertyType(Model::class),
                new ConstantStringType('*'),
            ],
            UnionType::class,
            "'*'|model property of Illuminate\Database\Eloquent\Model",
        ];

        yield [
            static fn () => [
                static::genericPropertyType(User::class),
                static::genericPropertyType(Account::class),
            ],
            UnionType::class,
            'model property of App\Account|model property of App\User',
        ];

        yield [
            static fn () => [
                static::genericPropertyType(User::class),
                new StringType(),
            ],
            StringType::class,
            'string',
        ];

        yield [
            static fn () => [
                static::genericPropertyType(User::class),
                new ConstantStringType('email'),
            ],
            GenericModelPropertyType::class,
            'model property of App\User',
        ];
    }

    /** @param class-string<Type> $expectedTypeClass */
    #[DataProvider('dataIntersect')]
    public function testIntersect(
        callable $types,
        string $expectedTypeClass,
        string $expectedTypeDescription,
    ): void {
        $types = $types();

        $actualType            = TypeCombinator::intersect(...$types);
        $actualTypeDescription = $actualType->describe(VerbosityLevel::precise());

        $this->assertSame($expectedTypeDescription, $actualTypeDescription);
        $this->assertInstanceOf($expectedTypeClass, $actualType);
    }

    /** @param class-string<Type> $expectedTypeClass */
    #[DataProvider('dataIntersect')]
    public function testIntersectInversed(
        callable $types,
        string $expectedTypeClass,
        string $expectedTypeDescription,
    ): void {
        $actualType            = TypeCombinator::intersect(...array_reverse($types()));
        $actualTypeDescription = $actualType->describe(VerbosityLevel::precise());

        $this->assertSame($expectedTypeDescription, $actualTypeDescription);
        $this->assertInstanceOf($expectedTypeClass, $actualType);
    }

    /** @return iterable<array{callable(mixed): Type[], class-string<Type>, string}> */
    public static function dataIntersect(): iterable
    {
        yield [
            static fn () => [
                static::genericPropertyType(User::class),
                static::genericPropertyType(Account::class),
            ],
            NeverType::class,
            '*NEVER*',
        ];

        yield [
            static fn () => [
                static::genericPropertyType(User::class),
                new StringType(),
            ],
            GenericModelPropertyType::class,
            'model property of App\User',
        ];

        yield [
            static fn () => [
                static::genericPropertyType(User::class),
                new ConstantStringType('email'),
            ],
            ConstantStringType::class,
            "'email'",
        ];
    }

    /** @return string[] */
    public static function getAdditionalConfigFiles(): array
    {
        return [
            __DIR__ . '/data/config-with-migrations.neon',
        ];
    }

    private static function genericPropertyType(string|Type $class): GenericModelPropertyType
    {
        return new GenericModelPropertyType(
            is_string($class) ? new ObjectType($class) : $class,
            self::getContainer()->getByType(ModelSchema::class),
            new ModelHelper(self::createReflectionProvider()),
            self::getContainer()->getByType(SchemaDependencyTracker::class),
        );
    }
}
