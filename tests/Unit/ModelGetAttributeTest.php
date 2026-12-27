<?php

declare(strict_types=1);

namespace Tests\Unit;

use DateTimeInterface;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\MissingAttributeException;
use Illuminate\Database\Eloquent\Model;
use PHPUnit\Framework\TestCase;

final class ModelGetAttributeTest extends TestCase
{
    public function testAttributesAndLoadedRelations(): void
    {
        $model = new class extends Model {
            /** @return Attribute<string, never> */
            protected function label(): Attribute
            {
                return Attribute::get(static fn () => 'computed');
            }
        };
        $model->setDateFormat('Y-m-d H:i:s');
        $model->mergeCasts(['enabled' => 'boolean', 'occurredAt' => 'immutable_datetime']);
        $model->setRawAttributes(['email' => 'user@example.com', 'enabled' => 1, 'occurredAt' => '2026-12-26 12:00:00']);
        $related = new class extends Model {
        };
        $model->setRelation('related', $related);

        self::assertSame('user@example.com', $model->getAttribute('email'));
        self::assertTrue($model->getAttribute('enabled'));
        self::assertInstanceOf(DateTimeInterface::class, $model->getAttribute('occurredAt'));
        self::assertEquals($model->occurredAt, $model->getAttribute('occurredAt'));
        self::assertSame('computed', $model->getAttribute('label'));
        self::assertSame($related, $model->getAttribute('related'));
        self::assertNull($model->getAttribute(''));
        self::assertNull($model->getAttribute('0'));
        self::assertSame([
            'email' => 'user@example.com',
            'enabled' => 1,
            'occurredAt' => '2026-12-26 12:00:00',
        ], $model->getAttributes());
    }

    public function testRawAttributesRetainAssignedPrimitiveValues(): void
    {
        $model = new class extends Model {
        };
        $model->mergeCasts(['enabled' => 'boolean', 'total' => 'integer']);
        $model->setRawAttributes(['enabled' => 1, 'total' => 7]);

        self::assertSame(['enabled' => 1, 'total' => 7], $model->getAttributes());

        $model->setAttribute('enabled', false);
        $model->setAttribute('total', '8');
        $model->setHidden(['enabled']);

        self::assertSame(['enabled' => false, 'total' => '8'], $model->getAttributes());
        self::assertFalse($model->getAttribute('enabled'));
        self::assertSame(8, $model->getAttribute('total'));
    }

    public function testMissingAttributesCanThrow(): void
    {
        $previous      = Model::preventsAccessingMissingAttributes();
        $model         = new class extends Model {
        };
        $model->exists = true;

        try {
            Model::preventAccessingMissingAttributes(false);
            self::assertNull($model->getAttribute('missing'));

            Model::preventAccessingMissingAttributes();
            $this->expectException(MissingAttributeException::class);
            $model->getAttribute('missing');
        } finally {
            Model::preventAccessingMissingAttributes($previous);
        }
    }
}
