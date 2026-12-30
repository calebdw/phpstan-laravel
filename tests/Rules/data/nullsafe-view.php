<?php

declare(strict_types=1);

namespace Tests\Rules\Data;

use Illuminate\View\Factory;

abstract class Rendered
{
    public Factory $views;
}

function test(?Rendered $rendered): void
{
    $rendered?->views->make('unused');
}
