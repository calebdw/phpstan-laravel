<?php

declare(strict_types=1);

namespace Tests\Unit;

use CalebDW\PhpstanLaravel\Rules\ApplicationDependencyRule;
use CalebDW\PhpstanLaravel\Support\ContainerHelper;
use CalebDW\PhpstanLaravel\Support\DependencyHelper;
use Illuminate\Container\Container;
use Illuminate\Foundation\Application;
use PhpParser\Node\Stmt\Nop;
use PHPStan\Analyser\DependencyTracker;
use PHPStan\Analyser\Scope;
use PHPStan\Reflection\ReflectionProvider;
use PHPUnit\Framework\TestCase;

final class ApplicationDependencyRuleTest extends TestCase
{
    public function testTracksTheApplicationEnvironmentAndCachedConfig(): void
    {
        $previous    = Container::getInstance();
        $application = new Application(__DIR__ . '/../application');
        $application->loadEnvironmentFrom('.env.analysis');
        $scope = $this->createStubForIntersectionOfInterfaces([Scope::class, DependencyTracker::class]);
        $files = [];
        $scope->method('trackFileDependency')->willReturnCallback(static function (string $file) use (&$files): void {
            $files[] = $file;
        });

        try {
            $rule = new ApplicationDependencyRule(new ContainerHelper($this->createStub(ReflectionProvider::class)), new DependencyHelper());

            self::assertSame([], $rule->processNode(new Nop(), $scope));
            self::assertSame([$application->environmentFilePath(), $application->getCachedConfigPath()], $files);
        } finally {
            Container::setInstance($previous);
        }
    }

    public function testIgnoresContainersWithoutAnApplication(): void
    {
        $previous = Container::getInstance();
        Container::setInstance(new Container());
        $scope = $this->createMockForIntersectionOfInterfaces([Scope::class, DependencyTracker::class]);
        $scope->expects(self::never())->method('trackFileDependency');

        try {
            $rule = new ApplicationDependencyRule(new ContainerHelper($this->createStub(ReflectionProvider::class)), new DependencyHelper());

            self::assertSame([], $rule->processNode(new Nop(), $scope));
        } finally {
            Container::setInstance($previous);
        }
    }
}
