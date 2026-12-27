<?php

declare(strict_types=1);

namespace Tests\Unit;

use CalebDW\PhpstanLaravel\Types\ViewStringType;
use Illuminate\Container\Container;
use Illuminate\Contracts\Container\Container as ContainerContract;
use Illuminate\Contracts\View\Factory;
use LogicException;
use PHPStan\Type\Constant\ConstantStringType;
use PHPStan\Type\IntegerType;
use PHPStan\Type\StringType;
use PHPUnit\Framework\TestCase;

final class ViewStringTypeTest extends TestCase
{
    private ContainerContract $original;

    private Container $container;

    protected function setUp(): void
    {
        $this->original  = Container::getInstance();
        $this->container = new Container();
        Container::setInstance($this->container);
    }

    protected function tearDown(): void
    {
        Container::setInstance($this->original);
    }

    public function testUnavailableFactoriesRemainUncertain(): void
    {
        $type = new ViewStringType();
        $name = new ConstantStringType('home');

        self::assertTrue($type->accepts($name, true)->maybe());
        self::assertTrue($type->isSuperTypeOf($name)->maybe());

        $this->container->bind(Factory::class, static fn () => throw new LogicException('View factory is unavailable.'));

        self::assertTrue($type->accepts($name, true)->maybe());
        self::assertTrue($type->isSuperTypeOf($name)->maybe());
    }

    public function testConfiguredFactoriesCheckViewNames(): void
    {
        $factory = $this->createStub(Factory::class);
        $factory->method('exists')->willReturnMap([['home', true], ['missing', false]]);
        $this->container->instance(Factory::class, $factory);
        $type = new ViewStringType();

        self::assertTrue($type->accepts(new ConstantStringType('home'), true)->yes());
        self::assertTrue($type->accepts(new ConstantStringType('missing'), true)->no());
        self::assertTrue($type->isSuperTypeOf(new ConstantStringType('home'))->yes());
        self::assertTrue($type->isSuperTypeOf(new ConstantStringType('missing'))->no());
    }

    public function testNonConstantTypesDoNotRequireAFactory(): void
    {
        $type = new ViewStringType();

        self::assertTrue($type->accepts(new StringType(), true)->maybe());
        self::assertTrue($type->isSuperTypeOf(new StringType())->maybe());
        self::assertTrue($type->accepts(new IntegerType(), true)->no());
        self::assertTrue($type->isSuperTypeOf(new IntegerType())->no());
        self::assertTrue($type->accepts(new ViewStringType(), true)->yes());
        self::assertTrue($type->isSuperTypeOf(new ViewStringType())->yes());
    }
}
