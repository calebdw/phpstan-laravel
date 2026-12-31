<?php

declare(strict_types=1);

use Boundwize\StructArmed\Architecture;
use Boundwize\StructArmed\Preset\Preset;
use Boundwize\StructArmed\Preset\Presets\Psr4Preset;
use Boundwize\StructArmed\Rule\Rules\Class_\MustBeFinalRule;

return Architecture::define()
    ->skip([
        Psr4Preset::CLASSES_MUST_MATCH_COMPOSER => [
            __DIR__ . '/tests/application/database/migrations',
        ],
        'source.must_be_final' => [
            __DIR__ . '/tests/application',
        ],
    ])
    ->withPresets(Preset::PSR4(), Preset::CODEQUALITY())

    ->rule(
        'source.must_be_final',
        new MustBeFinalRule('Source'),
    )

    ->layer('Collectors', 'src/Collectors/')
    ->layer('Ignore', 'src/Ignore/')
    ->layer('Methods', 'src/Methods/')
    ->layer('Parameters', 'src/Parameters/')
    ->layer('PhpDoc', 'src/PhpDoc/')
    ->layer('Properties', 'src/Properties/')
    ->layer('Reflection', 'src/Reflection/')
    ->layer('ReturnTypes', 'src/ReturnTypes/')
    ->layer('Rules', 'src/Rules/')
    ->layer('Schema', 'src/Schema/')
    ->layer('Support', 'src/Support/')
    ->layer('Types', 'src/Types/')
    ->layer('Validation', 'src/Validation/')
    ->ruleset([
        'Collectors'  => ['+Support'],
        'Ignore'      => ['+Support'],
        'Methods'     => ['+Support'],
        'Parameters'  => ['+Support'],
        'PhpDoc'      => ['+Types'],
        'Properties'  => ['+Support'],
        'Reflection'  => [],
        'ReturnTypes' => ['+Parameters', '+Types'],
        'Rules'       => ['+Collectors', '+Properties'],
        'Schema'      => ['Support'],
        'Support'     => ['Methods', 'Reflection', 'Schema', 'Validation'],
        'Types'       => ['+Support'],
        'Validation'  => [],
    ]);
