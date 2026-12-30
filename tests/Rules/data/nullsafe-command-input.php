<?php

declare(strict_types=1);

namespace Tests\Rules\Data;

use App\Console\Commands\FooCommand;

abstract class Runner
{
    public FooCommand $command;
}

function test(?Runner $runner): void
{
    $runner?->command->argument('argument');
    $runner?->command->argument('foobar');
    $runner?->command->option('foobar');
}
