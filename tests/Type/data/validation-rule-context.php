<?php

declare(strict_types=1);

namespace ValidationRuleExtension;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;

use function PHPStan\Testing\assertType;
use function validator;

/** @template T */
final class Probe implements ValidationRule
{
    /** @param T $value */
    public function __construct(public mixed $value)
    {
    }

    /**
     * @param U $value
     *
     * @return self<U>
     *
     * @template U
     */
    public static function of(mixed $value): self
    {
        return new self($value);
    }

    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
    }
}

function inlineContext(Request $request, int $level): void
{
    $probe = new Probe('high');
    $data  = $request->validate([
        'chain' => ['required', Probe::of($level)],
        ...['variable' => ['required', $probe]],
    ]);

    assertType("array{chain: 'scope, no class, no method, int, validate', variable: 'scope, no class, no method, string, validate'}", $data);
    assertType("'scope, no class, no method, int, validate'", $request->chain);

    assertType("array{a?: 'scope, no class, no method, int, make'}", Validator::make([], ['a' => Probe::of(1)])->validated());
    assertType("array{a?: 'scope, no class, no method, int, validator'}", validator([], ['a' => Probe::of(1)])->validated());
}

class ParentProbeRequest extends FormRequest
{
    protected const LEVEL = 1;

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return ['parent' => Probe::of(self::LEVEL)];
    }

    /** @return Probe<bool> */
    protected function probe(): Probe
    {
        return new Probe(true);
    }
}

class ProbeRequest extends ParentProbeRequest
{
    protected const LEVEL = 'high';

    /** @return array<string, mixed> */
    public function rules(): array
    {
        $level = 1;
        $probe = new Probe($level);

        return [
            ...parent::rules(),
            'constant' => Probe::of(self::LEVEL),
            'method' => $this->probe(),
            'argument' => Probe::of($level),
            'variable' => $probe,
        ];
    }
}

class InheritedProbeRequest extends ParentProbeRequest
{
    protected const LEVEL = 'high';

    public function inside(): void
    {
        $data = $this->validate([...parent::rules(), 'inline' => Probe::of(self::LEVEL)]);

        assertType("'scope, no class, no method, string, validate'", $data['inline']);
        assertType("'no scope, ParentProbeRequest, ParentProbeRequest::rules, int, no call'", $data['parent']);
    }
}

/** rules() is parsed, so its local variables have no type. The class that declares it gives `self` and `$this`. */
function formRequestContext(ProbeRequest $request, InheritedProbeRequest $inherited): void
{
    $data = $request->validated();

    assertType("'no scope, ParentProbeRequest, ParentProbeRequest::rules, int, no call'", $data['parent']);
    assertType("'no scope, ProbeRequest, ProbeRequest::rules, string, no call'", $data['constant']);
    assertType("'no scope, ProbeRequest, ProbeRequest::rules, bool, no call'", $data['method']);
    assertType("'no scope, ProbeRequest, ProbeRequest::rules, mixed, no call'", $data['argument']);
    assertType("'no scope, ProbeRequest, ProbeRequest::rules, no type, no call'", $data['variable']);

    assertType("array{parent?: 'no scope, ParentProbeRequest, ParentProbeRequest::rules, int, no call'}", $inherited->validated());
}

/** The rules of two requests read each other. The order of the requests does not change their types. */
function mutual(LeftProbeRequest $left, RightProbeRequest $right): void
{
    assertType("array{value: 'no scope, LeftProbeRequest, LeftProbeRequest::rules, int, no call', peer?: 'no scope, LeftProbeRequest, LeftProbeRequest::rules, string, no call'}", $left->validated());
    assertType("array{value: 'no scope, RightProbeRequest, RightProbeRequest::rules, int, no call', peer?: 'no scope, RightProbeRequest, RightProbeRequest::rules, string, no call'}", $right->validated());
}

class LeftProbeRequest extends FormRequest
{
    public RightProbeRequest $right;

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'value' => ['required', Probe::of(1)],
            'peer' => Probe::of($this->right->validated('value')),
        ];
    }
}

class RightProbeRequest extends FormRequest
{
    public LeftProbeRequest $left;

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'value' => ['required', Probe::of(1)],
            'peer' => Probe::of($this->left->validated('value')),
        ];
    }
}
