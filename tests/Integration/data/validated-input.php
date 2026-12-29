<?php

declare(strict_types=1);

namespace ValidatedInputIntegration;

use Illuminate\Support\ValidatedInput;

/** @param ValidatedInput<array{input: string, author: array{name: string}}> $input */
function reads(ValidatedInput $input): string
{
    return $input->input . $input->{'author.name'};
}

/** @extends ValidatedInput<array{title: string}> */
class CustomInput extends ValidatedInput
{
    public function input($key = null, $default = null): int
    {
        return 42;
    }

    public function __get($name): int
    {
        return 42;
    }
}

function overrides(CustomInput $input): int
{
    return $input->input('title') + $input->title + $input['title'];
}
