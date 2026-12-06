<?php

namespace ConfigDirectoriesBleedingEdge;

use Illuminate\Support\Facades\Config;

use function PHPStan\Testing\assertType;

function test(): void
{
    // a list in a config file stays a list when bleeding edge does not know the key order
    assertType('array{int, int, int}|null', config('package.nested.list'));
    assertType('array{int, int, int}', Config::array('package.nested.list'));
    assertType('array{key: string, list: array{int, int, int}, deep: array{key: string}}|null', config('package.nested'));

    // the same holds for a list read from the booted application's config
    assertType('true', array_is_list(Config::array('app.providers')));
}
