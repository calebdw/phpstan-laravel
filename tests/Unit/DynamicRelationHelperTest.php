<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Account;
use App\ChildUser;
use App\User;
use CalebDW\PhpstanLaravel\Support\DynamicRelationHelper;
use OutOfBoundsException;
use PHPStan\Analyser\FileAnalyser;
use PHPStan\Analyser\ResultCache\FileResultCacheValueExtension;
use PHPStan\Analyser\ValueDependencyCollector;
use PHPStan\Collectors\Registry;
use PHPStan\Rules\DirectRegistry;
use PHPStan\Testing\PHPStanTestCase;
use PHPStan\Type\VerbosityLevel;

final class DynamicRelationHelperTest extends PHPStanTestCase
{
    public function testInheritance(): void
    {
        $provider  = self::createReflectionProvider();
        $container = self::getContainer();
        $helper    = $container->getByType(DynamicRelationHelper::class);
        $user      = $provider->getClass(User::class);

        self::assertTrue($helper->hasRelation($user, 'registeredAccounts'));
        self::assertTrue($helper->hasRelation($provider->getClass(ChildUser::class), 'registeredAccounts'));
        self::assertFalse($helper->hasRelation($user, 'registeredChildOnly'));
        self::assertFalse($helper->hasRelation($provider->getClass(Account::class), 'registeredAccounts'));
    }

    public function testResolverFilesAreTracked(): void
    {
        $container = self::getContainer();
        $collector = $container->getByType(ValueDependencyCollector::class);
        $id        = ValueDependencyCollector::getId(
            FileResultCacheValueExtension::class,
            $collector->getFileKey(__DIR__ . '/../bootstrap.php'),
        );

        self::assertContains($id, $this->dependencies(__DIR__ . '/data/dynamic-relation-dependency.php'));
        self::assertNotContains($id, $this->dependencies(__DIR__ . '/data/no-dynamic-relation-dependency.php'));
    }

    /** @return list<string> */
    private function dependencies(string $file): array
    {
        $result = self::getContainer()->getByType(FileAnalyser::class)->analyseFile(
            $file,
            [$file => true],
            new DirectRegistry([]),
            new Registry([]),
            null,
        );

        self::assertSame([], $result->getErrors());

        return $result->getValueDependencies()['dependents'][$file]['analysis'] ?? [];
    }

    public function testGetRelationBuildsTheMethodWithoutAPreviousLookup(): void
    {
        $class  = self::createReflectionProvider()->getClass(User::class);
        $helper = self::getContainer()->getByType(DynamicRelationHelper::class);
        $method = $helper->getRelation($class, 'registeredAccounts');

        self::assertSame('registeredAccounts', $method->getName());
        self::assertSame($class, $method->getDeclaringClass());
        self::assertCount(1, $method->getVariants());
        self::assertSame([], $method->getVariants()[0]->getParameters());
        self::assertSame($method->getVariants()[0]->getReturnType(), $helper->getRelationType($class, 'registeredAccounts'));
        self::assertSame(
            'Illuminate\Database\Eloquent\Relations\HasMany<App\Account, App\User>',
            $method->getVariants()[0]->getReturnType()->describe(VerbosityLevel::precise()),
        );
    }

    public function testGetRelationThrowsForAnUnregisteredName(): void
    {
        $class  = self::createReflectionProvider()->getClass(User::class);
        $helper = self::getContainer()->getByType(DynamicRelationHelper::class);

        $this->expectException(OutOfBoundsException::class);
        $this->expectExceptionMessage('Dynamic relation App\User::unregisteredRelation() is not registered.');
        $helper->getRelation($class, 'unregisteredRelation');
    }

    public function testRelationsAreCachedPerReceiver(): void
    {
        $provider  = self::createReflectionProvider();
        $helper    = self::getContainer()->getByType(DynamicRelationHelper::class);
        $user      = $provider->getClass(User::class);
        $child     = $provider->getClass(ChildUser::class);
        $parent    = $helper->getRelation($user, 'registeredAccounts');
        $inherited = $helper->getRelation($child, 'registeredAccounts');

        self::assertSame($parent, $helper->getRelation($user, 'registeredAccounts'));
        self::assertSame($inherited, $helper->getRelation($child, 'registeredAccounts'));
        self::assertNotSame($parent, $inherited);
        self::assertSame($child, $inherited->getDeclaringClass());
    }

    /** @return list<string> */
    public static function getAdditionalConfigFiles(): array
    {
        return [__DIR__ . '/../Type/data/config-with-migrations.neon'];
    }
}
