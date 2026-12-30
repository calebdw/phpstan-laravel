<?php

namespace DateHelpersImmutable;

use App\User;
use Illuminate\Console\Scheduling\Event;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;
use Illuminate\Support\Fluent;
use Illuminate\Support\Facades\Date;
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
    assertType('Carbon\CarbonImmutable', now());
    assertType('Carbon\CarbonImmutable', today());
    assertType('Carbon\CarbonImmutable', Date::now());
    assertType('Carbon\CarbonImmutable|null', Date::make('today'));
}

final class Post extends Model
{
    public function publishedAt(mixed $value): void
    {
        assertType('Carbon\CarbonImmutable', $this->asDateTime($value));
        assertType('Carbon\CarbonImmutable', $this->asDate($value));
    }
}

function nullsafe(?User $user): void
{
    assertType('Carbon\CarbonImmutable|null', $user?->replicate()->freshTimestamp());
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

final class InheritedRequest extends Request
{
}

function inherited(InheritedRequest $request): void
{
    assertType('Carbon\CarbonImmutable|null', $request->date('starts_at'));
}

function unionReceiver(Request|ValidatedInput $data): void
{
    assertType('Carbon\CarbonImmutable|null', $data->date('starts_at'));
}

function unionWithOverride(LegacyRequest|ValidatedInput $data): void
{
    assertType('Carbon\Carbon|Carbon\CarbonImmutable|null', $data->date('starts_at'));
}

final class MutableRequest extends Request
{
    /** @return \Illuminate\Support\Carbon|null */
    public function date($key, $format = null, $tz = null)
    {
        return null;
    }
}

function mutableOverride(MutableRequest $request, MutableRequest|ValidatedInput $data): void
{
    assertType('Illuminate\Support\Carbon|null', $request->date('starts_at'));
    assertType('Carbon\CarbonImmutable|Illuminate\Support\Carbon|null', $data->date('starts_at'));
}
