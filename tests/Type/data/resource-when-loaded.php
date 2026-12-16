<?php

declare(strict_types=1);

namespace ResourceWhenLoaded;

use Illuminate\Database\Eloquent\Attributes\UseResource;
use Illuminate\Database\Eloquent\Attributes\CollectedBy;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\MorphTo;
use Illuminate\Http\Resources\Json\JsonResource;
use function PHPStan\Testing\assertType;

#[UseResource(DepartmentResource::class)]
class Department extends Model {}

class DepartmentResource extends JsonResource {}

#[UseResource(TeamResource::class)]
#[CollectedBy(Teams::class)]
class Team extends Model {}

/** @template TKey of array-key
 *  @template TModel of Model
 *  @extends Collection<TKey, TModel>
 */
class Teams extends Collection {}

class TeamResource extends JsonResource {}

class Employee extends Model
{
    /** @return BelongsTo<Department, $this> */
    public function department(): BelongsTo
    {
        return $this->belongsTo(Department::class);
    }

    /** @return HasMany<Team, $this> */
    public function teams(): HasMany
    {
        return $this->hasMany(Team::class);
    }

    /** @return HasMany<Department, $this> */
    public function departments(): HasMany
    {
        return $this->hasMany(Department::class);
    }

    /** @return MorphTo<Department|Team, $this> */
    public function owner(): MorphTo
    {
        return $this->morphTo();
    }
}

/** @mixin Employee */
class EmployeeResource extends JsonResource
{
    /** @param 'department'|'owner' $relationship
     *  @param 'department'|'missing' $uncertain
     *  @param 'department'|'teams' $plural
     */
    public function test(string $relationship, string $uncertain, string $unknown, string $plural): void
    {
        $this->whenLoaded('department', fn ($d) => assertType('ResourceWhenLoaded\Department', $d));
        $this->whenLoaded('department', fn ($d) => assertType('ResourceWhenLoaded\DepartmentResource', $d->toResource()));
        $this->whenLoaded('teams', fn ($t) => assertType('ResourceWhenLoaded\Teams<int, ResourceWhenLoaded\Team>', $t));
        $this->whenLoaded('departments', fn ($d) => assertType('Illuminate\Database\Eloquent\Collection<int, ResourceWhenLoaded\Department>', $d));
        $this->whenLoaded('teams', fn ($t) => $t->map(fn ($m) => assertType('ResourceWhenLoaded\TeamResource', $m->toResource())));
        $this->whenLoaded('owner', fn ($o) => assertType('ResourceWhenLoaded\Department|ResourceWhenLoaded\Team', $o));
        $this->whenLoaded('owner', fn ($o) => assertType('ResourceWhenLoaded\DepartmentResource|ResourceWhenLoaded\TeamResource', $o->toResource()));
        $this->whenLoaded($relationship, fn ($v) => assertType('ResourceWhenLoaded\Department|ResourceWhenLoaded\Team', $v));
        $this->whenLoaded($plural, fn ($v) => assertType('ResourceWhenLoaded\Department|ResourceWhenLoaded\Teams<int, ResourceWhenLoaded\Team>', $v));
        $this->whenLoaded($uncertain, fn ($v) => assertType('mixed', $v));
        $this->whenLoaded($unknown, fn ($v) => assertType('mixed', $v));
        $this->whenLoaded('missing', fn ($v) => assertType('mixed', $v));
        $this->whenLoaded('department.name', fn ($v) => assertType('mixed', $v));
        $this->whenLoaded(value: fn ($d) => assertType('ResourceWhenLoaded\DepartmentResource', $d->toResource()), relationship: 'department');
        $this->whenLoaded('department', fn ($d) => $d, fn ($v) => assertType('mixed', $v));
    }

    public function unionReceiver(EmployeeResource|CustomWhenLoadedResource $resource): void
    {
        $resource->whenLoaded('department', fn ($d) => assertType('mixed', $d));
    }
}

/** @property Employee $resource */
class PropertyResource extends JsonResource
{
    public function test(): void
    {
        $this->whenLoaded('department', fn ($d) => assertType('ResourceWhenLoaded\DepartmentResource', $d->toResource()));
    }
}

class InheritedResource extends EmployeeResource
{
    public function inherited(): void
    {
        $this->whenLoaded('department', fn ($d) => assertType('ResourceWhenLoaded\Department', $d));
    }
}

class UnknownResource extends JsonResource
{
    public function test(): void
    {
        $this->whenLoaded('department', fn ($d) => assertType('mixed', $d));
    }
}

class OtherEmployee extends Model
{
    /** @return BelongsTo<Team, $this> */
    public function department(): BelongsTo
    {
        return $this->belongsTo(Team::class);
    }
}

/** @mixin Employee|OtherEmployee */
class UnionResource extends JsonResource
{
    public function test(): void
    {
        $this->whenLoaded('department', fn ($d) => assertType('ResourceWhenLoaded\Department|ResourceWhenLoaded\Team', $d));
        $this->whenLoaded('department', fn ($d) => assertType('ResourceWhenLoaded\DepartmentResource|ResourceWhenLoaded\TeamResource', $d->toResource()));
        $this->whenLoaded('teams', fn ($t) => assertType('mixed', $t));
    }
}

/** @property Employee|OtherEmployee $resource */
class UnionPropertyResource extends JsonResource
{
    public function test(): void
    {
        $this->whenLoaded('department', fn ($d) => assertType('ResourceWhenLoaded\DepartmentResource|ResourceWhenLoaded\TeamResource', $d->toResource()));
    }
}

/** @mixin Employee */
class CustomWhenLoadedResource extends JsonResource
{
    protected function whenLoaded($relationship, $value = null, $default = new \Illuminate\Http\Resources\MissingValue)
    {
        return $value;
    }

    public function test(): void
    {
        $this->whenLoaded('department', fn ($d) => assertType('mixed', $d));
    }
}
