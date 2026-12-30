<?php

namespace DateHelpersCustom;

use App\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Date;
use Illuminate\Support\Stringable;

use function PHPStan\Testing\assertType;

function test(Request $request, User $user, Stringable $string, ?User $nullable): void
{
    assertType('App\CustomCarbon|null', $request->date('starts_at'));
    assertType('App\CustomCarbon', $user->freshTimestamp());
    assertType('App\CustomCarbon|null', $nullable?->replicate()->freshTimestamp());
    assertType('App\CustomCarbon', $string->toDate());
    assertType('App\CustomCarbon', now());
    assertType('App\CustomCarbon', today());
    assertType('App\CustomCarbon', Date::now());
    assertType('App\CustomCarbon|null', Date::make('today'));
}

final class Post extends Model
{
    public function publishedAt(mixed $value): void
    {
        assertType('App\CustomCarbon', $this->asDateTime($value));
        assertType('App\CustomCarbon', $this->asDate($value));
    }
}
