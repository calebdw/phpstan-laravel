<?php

namespace DateHelpers;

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
    assertType('Illuminate\Support\Carbon|null', $request->date('starts_at'));
    assertType('Illuminate\Support\Carbon|null', $request->date('starts_at', 'Y-m-d'));
    assertType('Illuminate\Support\Carbon|null', $validated->date('starts_at'));
    assertType('Illuminate\Support\Carbon|null', $fluent->date('starts_at'));
    assertType('Illuminate\Support\Carbon|null', $query->date('starts_at'));
    assertType('Illuminate\Support\Carbon|null', $attributes->date('starts_at'));
    assertType('Illuminate\Support\Carbon', $user->freshTimestamp());
    assertType('Illuminate\Support\Carbon', $string->toDate());
    assertType('Illuminate\Support\Carbon', $string->toDate('Y-m-d'));
    assertType('Illuminate\Support\Carbon', $event->nextRunDate());
}

final class Post extends Model
{
    public function publishedAt(mixed $value): void
    {
        assertType('Illuminate\Support\Carbon', $this->asDateTime($value));
        assertType('Illuminate\Support\Carbon', $this->asDate($value));
    }
}
