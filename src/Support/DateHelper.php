<?php

declare(strict_types=1);

namespace CalebDW\PhpstanLaravel\Support;

use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Date;
use PHPStan\DependencyInjection\AutowiredService;
use PHPStan\Type\ObjectType;

use function class_exists;

#[AutowiredService]
final class DateHelper
{
    /** @var array<class-string, ObjectType> */
    private array $types = [];

    public function getType(): ObjectType
    {
        $class = class_exists(Date::class) ? Date::now()::class : Carbon::class;

        return $this->types[$class] ??= new ObjectType($class);
    }
}
