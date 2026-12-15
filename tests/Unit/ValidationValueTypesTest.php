<?php

declare(strict_types=1);

namespace Tests\Unit;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Http\Request;
use Illuminate\Translation\ArrayLoader;
use Illuminate\Translation\Translator;
use Illuminate\Validation\Factory;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;
use stdClass;

use function array_fill_keys;
use function array_keys;

class ValidationValueTypesTest extends TestCase
{
    #[Test]
    public function it_preserves_decoded_json_values_without_casting_helpers(): void
    {
        $request = Request::create(
            '/',
            'POST',
            server: ['CONTENT_TYPE' => 'application/json'],
            content: '{"text":"hello","count":42,"active":true,"ratio":1.5,"tags":["red"],"options":{"mode":"fast"},"note":null}',
        );
        $values  = [
            'text' => 'hello',
            'count' => 42,
            'active' => true,
            'ratio' => 1.5,
            'tags' => ['red'],
            'options' => ['mode' => 'fast'],
            'note' => null,
        ];

        self::assertSame($values, $request->all());
        self::assertSame($values, $this->validate($request->all()));

        foreach ($values as $key => $value) {
            self::assertSame($value, $request->input($key));
            self::assertSame($value, $request->$key);
        }
    }

    #[Test]
    public function it_preserves_bracketed_query_arrays(): void
    {
        $request = Request::create('/?count=42&tags[]=red&tags[]=blue');

        self::assertSame('42', $request->count);
        self::assertSame(['red', 'blue'], $request->tags);
        self::assertSame(['count' => '42', 'tags' => ['red', 'blue']], $this->validate($request->all()));
    }

    #[Test]
    public function it_preserves_arbitrary_validator_objects(): void
    {
        $value = new stdClass();

        self::assertSame($value, $this->validate(['value' => $value])['value']);
    }

    /**
     * @param array<string, mixed> $values
     *
     * @return array<string, mixed>
     */
    private function validate(array $values): array
    {
        $rule = new class implements ValidationRule {
            public function validate(string $attribute, mixed $value, Closure $fail): void
            {
            }
        };

        return (new Factory(new Translator(new ArrayLoader(), 'en')))
            ->make($values, array_fill_keys(array_keys($values), [$rule]))
            ->validated();
    }
}
