<?php

namespace App;

class RawPluckModel extends User
{
    protected $table = 'users';

    /** @var array<string, string> */
    protected $casts = [
        'id' => 'string',
        'int' => 'boolean',
    ];
}
