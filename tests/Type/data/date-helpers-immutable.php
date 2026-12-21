<?php

namespace DateHelpersImmutable;

use App\User;
use Illuminate\Console\Scheduling\Event;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;
use Illuminate\Support\Fluent;
use Illuminate\Support\Stringable;
use Illuminate\Support\UriQueryString;
use Illuminate\Support\ValidatedInput;
use Illuminate\View\ComponentAttributeBag;

use function PHPStan\Testing\assertType;

function test(
    Request $request,
    ValidatedInput $validated,
    Fluent $fluent,
    UriQueryString $query,
    ComponentAttributeBag $attributes,
    User $user,
    Stringable $string,
    Event $event,
): void {
    assertType('Carbon\CarbonImmutable|null', $request->date('starts_at'));
    assertType('Carbon\CarbonImmutable|null', $request->date('starts_at', 'Y-m-d'));
    assertType('Carbon\CarbonImmutable|null', $validated->date('starts_at'));
    assertType('Carbon\CarbonImmutable|null', $fluent->date('starts_at'));
    assertType('Carbon\CarbonImmutable|null', $query->date('starts_at'));
    assertType('Carbon\CarbonImmutable|null', $attributes->date('starts_at'));
    assertType('Carbon\CarbonImmutable', $user->freshTimestamp());
    assertType('Carbon\CarbonImmutable', $string->toDate());
    assertType('Carbon\CarbonImmutable', $string->toDate('Y-m-d'));
    assertType('Carbon\CarbonImmutable', $event->nextRunDate());
}

final class Post extends Model
{
    public function publishedAt(mixed $value): void
    {
        assertType('Carbon\CarbonImmutable', $this->asDateTime($value));
    }
}

final class LegacyRequest extends Request
{
    /** @return \Carbon\Carbon|null */
    public function date($key, $format = null, $tz = null)
    {
        return null;
    }
}

function override(LegacyRequest $request): void
{
    assertType('Carbon\Carbon|null', $request->date('starts_at'));
}
