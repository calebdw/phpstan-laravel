<?php

declare(strict_types=1);

namespace Tests\Unit;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Http\Request;
use Illuminate\Translation\ArrayLoader;
use Illuminate\Translation\Translator;
use Illuminate\Validation\Factory;
use Illuminate\Validation\Rule;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;
use stdClass;
use Stringable;

use function array_fill_keys;
use function array_keys;
use function ini_set;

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

    #[Test]
    public function it_preserves_values_accepted_by_loose_array_in_comparisons(): void
    {
        $factory = new Factory(new Translator(new ArrayLoader(), 'en'));
        $values  = [1, '1', true, 1.0, 2, '2', 2.0];

        foreach (
            [
                ['required', 'array', 'in:1,2'],
                ['required', Rule::array(), Rule::in([1, 2])],
                ['required', 'list', 'array', Rule::in(['1', '2'])],
            ] as $rules
        ) {
            self::assertSame(
                ['ids' => $values],
                $factory->make(['ids' => $values], ['ids' => $rules])->validated(),
            );
        }

        self::assertSame(
            ['ids' => [false, null, '']],
            $factory->make(['ids' => [false, null, '']], ['ids' => 'required|array|in:'])->validated(),
        );
    }

    #[Test]
    public function it_preserves_stringable_items_accepted_by_array_in_rules(): void
    {
        $numeric = new class implements Stringable {
            public function __toString(): string
            {
                return '1';
            }
        };
        $label   = new class implements Stringable {
            public function __toString(): string
            {
                return 'admin';
            }
        };
        $factory = new Factory(new Translator(new ArrayLoader(), 'en'));

        self::assertSame(
            ['ids' => [$numeric]],
            $factory->make(['ids' => [$numeric]], ['ids' => 'required|array|in:1,2'])->validated(),
        );
        self::assertSame(
            ['roles' => [$label]],
            $factory->make(['roles' => [$label]], ['roles' => 'required|array|in:admin,editor'])->validated(),
        );
    }

    #[Test]
    public function it_accepts_distinct_floats_with_the_same_string_representation(): void
    {
        $precision = ini_set('precision', '14');
        self::assertNotFalse($precision);

        try {
            $factory = new Factory(new Translator(new ArrayLoader(), 'en'));
            $values  = [1.0000000000000002, 2.0000000000000004];

            self::assertSame('1', (string) $values[0]);
            self::assertSame('2', (string) $values[1]);
            self::assertSame(
                ['ids' => $values],
                $factory->make(['ids' => $values], ['ids' => 'required|array|in:1,2'])->validated(),
            );
        } finally {
            ini_set('precision', $precision);
        }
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
