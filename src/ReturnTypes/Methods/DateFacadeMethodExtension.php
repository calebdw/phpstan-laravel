<?php

declare(strict_types=1);

namespace CalebDW\PhpstanLaravel\ReturnTypes\Methods;

use CalebDW\PhpstanLaravel\Support\CallHelper;
use CalebDW\PhpstanLaravel\Support\DateHelper;
use Illuminate\Console\Scheduling\Event;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon as IlluminateCarbon;
use Illuminate\Support\Fluent;
use Illuminate\Support\Stringable;
use Illuminate\Support\UriQueryString;
use Illuminate\Support\ValidatedInput;
use Illuminate\View\ComponentAttributeBag;
use PhpParser\Node\Expr\MethodCall;
use PHPStan\Analyser\Scope;
use PHPStan\Reflection\MethodReflection;
use PHPStan\Reflection\ParametersAcceptorSelector;
use PHPStan\Type\DynamicMethodReturnTypeExtension;
use PHPStan\Type\ObjectType;
use PHPStan\Type\Type;
use PHPStan\Type\TypeCombinator;
use PHPStan\Type\TypeTraverser;
use PHPStan\Type\TypeUtils;

use function in_array;

/**
 * Laravel declares these methods as returning `Illuminate\Support\Carbon`, but they build the date through the
 * `Date` facade, so they return the class the application passed to `Date::use()`.
 */
final class DateFacadeMethodExtension implements DynamicMethodReturnTypeExtension
{
    private const array METHODS = [
        'asDate' => [Model::class],
        'asDateTime' => [Model::class],
        'date' => [Request::class, Fluent::class, UriQueryString::class, ValidatedInput::class, ComponentAttributeBag::class],
        'freshTimestamp' => [Model::class],
        'nextRunDate' => [Event::class],
        'toDate' => [Stringable::class],
    ];

    /** @param class-string $class */
    public function __construct(
        private CallHelper $callHelper,
        private string $class,
        private DateHelper $dateHelper,
    ) {
    }

    public function getClass(): string
    {
        return $this->class;
    }

    public function isMethodSupported(MethodReflection $methodReflection): bool
    {
        return isset(self::METHODS[$methodReflection->getName()]);
    }

    public function getTypeFromMethodCall(MethodReflection $methodReflection, MethodCall $methodCall, Scope $scope): Type|null
    {
        $dateType = $this->dateHelper->getType();

        if ($dateType->getClassName() === IlluminateCarbon::class) {
            return null;
        }

        $types     = [];
        $supported = false;

        foreach (TypeUtils::flattenTypes($this->callHelper->receiverType($methodCall, $scope)) as $receiver) {
            if (! $receiver->hasMethod($methodReflection->getName())->yes()) {
                return null;
            }

            $method     = $receiver->getMethod($methodReflection->getName(), $scope);
            $returnType = ParametersAcceptorSelector::selectFromArgs(
                $scope,
                $methodCall->getArgs(),
                $method->getVariants(),
                $method->getNamedArgumentsVariants(),
            )->getReturnType();

            if (in_array($method->getDeclaringClass()->getName(), self::METHODS[$method->getName()] ?? [], strict: true)) {
                $supported  = true;
                $returnType = TypeTraverser::map($returnType, static function (Type $type, callable $traverse) use ($dateType): Type {
                    if ($type->equals(new ObjectType(IlluminateCarbon::class))) {
                        return $dateType;
                    }

                    return $traverse($type);
                });
            }

            $types[] = $returnType;
        }

        return $supported ? TypeCombinator::union(...$types) : null;
    }
}
