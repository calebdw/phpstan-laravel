<?php

declare(strict_types=1);

namespace Tests\Unit;

use ArrayAccess;
use PHPUnit\Framework\TestCase;
use stdClass;

use function data_get;
use function get_debug_type;

final class DataGetTest extends TestCase
{
    public function testIntegerSegmentsPreserveTheRuntimeOffsetAndPropertyBehavior(): void
    {
        $target = new class extends stdClass implements ArrayAccess {
            public bool $hasOffset = true;

            public function offsetExists(mixed $offset): bool
            {
                return $this->hasOffset;
            }

            public function offsetGet(mixed $offset): string
            {
                return get_debug_type($offset);
            }

            public function offsetSet(mixed $offset, mixed $value): void
            {
            }

            public function offsetUnset(mixed $offset): void
            {
            }
        };

        self::assertSame('string', data_get($target, 7));
        self::assertSame('int', data_get($target, [7]));

        $target->{'7'}     = 42;
        $target->hasOffset = false;

        self::assertSame(42, data_get($target, 7));
        self::assertSame(42, data_get($target, [7]));
        self::assertSame('missing', data_get($target, 8, 'missing'));
    }
}
