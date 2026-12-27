<?php

declare(strict_types=1);

namespace ResourceCollectionsIntegration;

use Illuminate\Database\Eloquent\Attributes\UseResource;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Http\Resources\Json\ResourceCollection;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;

#[UseResource(UserResource::class)]
class User extends Model {}

class UserResource extends JsonResource
{
    public function label(): string
    {
        return 'user';
    }
}

/**
 * @param Collection<string, User> $users
 * @param LengthAwarePaginator<int, User> $pages
 */
function resources(Collection $users, LengthAwarePaginator $pages): void
{
    foreach ($users->toResourceCollection() as $key => $resource) {
        acceptsString($key);
        acceptsString($resource->label());
    }

    foreach (UserResource::collection($pages) as $key => $resource) {
        acceptsInteger($key);
        acceptsString($resource->label());
    }

    $users->toResourceCollection()->collection?->map(fn ($r) => $r->label());

    foreach ($pages->toResourceCollection() as $resource) {
        $resource->missingResourceMethod();
    }
}

function acceptsString(string $value): void {}
function acceptsInteger(int $value): void {}

class UnparameterizedCollection extends ResourceCollection {}
