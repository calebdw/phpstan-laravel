<?php

declare(strict_types=1);

namespace NullsafeReceivers;

use App\User;
use Illuminate\Foundation\Http\FormRequest;

use function PHPStan\Testing\assertType;

class StorePost extends FormRequest
{
    /** @return array<string, list<string>> */
    public function rules(): array
    {
        return ['title' => ['required', 'string']];
    }
}

function builders(?User $user): void
{
    assertType('int<0, max>|null', $user?->accounts()->value('id'));
    assertType('int<0, max>|null', $user?->accounts()->soleValue('id'));
    assertType('int<0, max>|null', $user?->accounts()->valueOrFail('id'));
    assertType('string|null', $user?->newQuery()->value('name'));
    assertType('Illuminate\Support\Collection<int, int<0, max>>|null', $user?->accounts()->pluck('id'));
    assertType('Illuminate\Support\Collection<int, string>|null', $user?->newQuery()->pluck('name'));
    assertType('int<0, max>|null', $user?->newQuery()->max('id'));
    assertType("'accounts.id'|null", $user?->accounts()->qualifyColumn('id'));
}

function models(?User $user): void
{
    assertType('string|null', $user?->replicate()->getAttribute('email'));
    assertType('string|null', $user?->replicate()->getOriginal('email'));
    assertType('int|null', $user?->replicate()->getKey());
    assertType("'users.id'|null", $user?->replicate()->qualifyColumn('id'));
}

function validated(?StorePost $post): void
{
    assertType('string|null', $post?->safe()->input('title'));
    assertType('array{title: string}|null', $post?->safe()->only(['title']));
}
