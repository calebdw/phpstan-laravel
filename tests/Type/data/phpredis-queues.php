<?php

namespace PhpRedisQueues;

use Closure;
use Illuminate\Redis\Connections\PhpRedisConnection;

use function PHPStan\Testing\assertType;

function queues(PhpRedisConnection $connection, Closure $callback, Closure|null $optional): void
{
    assertType('Redis|false', $connection->pipeline());
    assertType('Redis|false', $connection->transaction(null));
    assertType('array<int, mixed>|Redis|false', $connection->pipeline($callback));
    assertType('array<int, mixed>|Redis|false', $connection->transaction(callback: $callback));
    assertType('array<int, mixed>|Redis|false', $connection->transaction($optional));
}
