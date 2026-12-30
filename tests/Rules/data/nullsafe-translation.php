<?php

declare(strict_types=1);

namespace Tests\Rules\Data;

use Illuminate\Translation\Translator;

abstract class Localized
{
    public Translator $translator;
}

function test(?Localized $localized): void
{
    $localized?->translator->get('messages.test');
}
