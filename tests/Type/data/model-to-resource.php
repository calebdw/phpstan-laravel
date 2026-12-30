<?php

declare(strict_types=1);

namespace ModelToResource {

    use Illuminate\Database\Eloquent\Attributes\UseResource;
    use Illuminate\Database\Eloquent\Model;
    use Illuminate\Http\Resources\Json\JsonResource;
    use function PHPStan\Testing\assertType;

    class DepartmentResource extends JsonResource {}
    class OtherResource extends JsonResource {}

    #[UseResource(DepartmentResource::class)]
    class Department extends Model {}

    #[UseResource(class: OtherResource::class)]
    class Other extends Model {}

    class ChildDepartment extends Department {}
    class Unknown extends Model {}

    #[UseResource(DepartmentResource::class)]
    class NoConstruction extends Model
    {
        public function __construct()
        {
            throw new \LogicException('Resource discovery must not construct models.');
        }
    }

    #[UseResource(DepartmentResource::class)]
    trait ResourceAttribute {}

    class TraitAttribute extends Model
    {
        use ResourceAttribute;
    }

    #[UseResource(\stdClass::class)]
    class InvalidResource extends Model {}

    #[UseResource(DepartmentResource::class)]
    class Custom extends Model
    {
        public function toResource(?string $resourceClass = null): OtherResource
        {
            return new OtherResource($this);
        }
    }

    #[UseResource(DepartmentResource::class)]
    class DocumentedOverride extends Model
    {
        /** @return OtherResource */
        public function toResource(?string $resourceClass = null): JsonResource
        {
            return new OtherResource($this);
        }
    }

    trait DeclaredResource
    {
        /** @return DepartmentResource */
        public function toResource(?string $resourceClass = null): JsonResource
        {
            return new DepartmentResource($this);
        }
    }

    class TraitOverride extends ChildDepartment
    {
        use DeclaredResource;
    }

    trait InheritedResourceResolver
    {
        protected function resolveResourceFromAttribute(string $class): ?string
        {
            return DepartmentResource::class;
        }
    }

    class CustomResolver extends Department
    {
        use InheritedResourceResolver;
    }

    class CustomDiscovery extends Department
    {
        public static function guessResourceName(): array
        {
            return [OtherResource::class];
        }
    }

    class CustomMakeResource extends JsonResource
    {
        public static function make(...$parameters): OtherResource
        {
            return new OtherResource($parameters[0]);
        }
    }

    function nullsafe(?Department $model): void
    {
        assertType('ModelToResource\DepartmentResource|null', $model?->replicate()->toResource());
    }

    /** @param class-string<JsonResource> $unknown
     *  @param class-string<DepartmentResource>|class-string<OtherResource> $resources
     */
    function test(Department|Other $model, string $unknown, string $resources, bool $condition): void
    {
        assertType('ModelToResource\DepartmentResource', (new Department())->toResource());
        assertType('ModelToResource\OtherResource', (new Other())->toResource());
        assertType('ModelToResource\DepartmentResource|ModelToResource\OtherResource', $model->toResource());
        assertType('ModelToResource\DepartmentResource|ModelToResource\OtherResource', $model->toResource($resources));
        assertType('ModelToResource\DepartmentResource|ModelToResource\OtherResource', $model->toResource($condition ? DepartmentResource::class : OtherResource::class));
        assertType('ModelToResource\OtherResource', (new Department())->toResource(resourceClass: OtherResource::class));
        assertType('ModelToResource\DepartmentResource|ModelToResource\OtherResource', (new Department())->toResource($condition ? OtherResource::class : null));
        assertType('Illuminate\Http\Resources\Json\JsonResource', (new Department())->toResource($unknown));
        assertType('Illuminate\Http\Resources\Json\JsonResource', (new ChildDepartment())->toResource());
        assertType('Illuminate\Http\Resources\Json\JsonResource', (new Unknown())->toResource());
        assertType('Illuminate\Http\Resources\Json\JsonResource', (new TraitAttribute())->toResource());
        assertType('Illuminate\Http\Resources\Json\JsonResource', (new InvalidResource())->toResource());
        assertType('Illuminate\Http\Resources\Json\JsonResource', $model->toResource('NonexistentResource'));
        assertType('ModelToResource\DepartmentResource', (new NoConstruction())->toResource());
        assertType('ModelToResource\OtherResource', (new Custom())->toResource());
        assertType('ModelToResource\OtherResource', (new Custom())->toResource(DepartmentResource::class));
        assertType('ModelToResource\OtherResource', (new DocumentedOverride())->toResource());
        assertType('ModelToResource\DepartmentResource', (new TraitOverride())->toResource());
        assertType('ModelToResource\DepartmentResource|ModelToResource\OtherResource', ($condition ? new Custom() : new Department())->toResource());
        assertType('Illuminate\Http\Resources\Json\JsonResource', (new CustomResolver())->toResource());
        assertType('Illuminate\Http\Resources\Json\JsonResource', (new CustomDiscovery())->toResource());
        assertType('Illuminate\Http\Resources\Json\JsonResource', (new Department())->toResource(CustomMakeResource::class));
        assertType('Illuminate\Http\Resources\Json\JsonResource', ($condition ? new Department() : new Unknown())->toResource());
        assertType('ResourceDiscovery\Http\Resources\TeamResource', (new \ResourceDiscovery\Models\Team())->toResource());
        assertType('ResourceDiscovery\Http\Resources\Nested\Member', (new \ResourceDiscovery\Models\Nested\Member())->toResource());
        assertType('ResourceDiscovery\Http\Resources\MissingAttributeResource', (new \ResourceDiscovery\Models\MissingAttribute())->toResource());
        assertType('ResourceDiscovery\Http\Resources\ChildResource', (new \ResourceDiscovery\Models\Child())->toResource());
        assertType('ModelToResource\DepartmentResource', (new \ResourceDiscovery\Models\ParentModel())->toResource());
    }
}

namespace ResourceDiscovery\Models {
    class Team extends \Illuminate\Database\Eloquent\Model {}

    #[\Illuminate\Database\Eloquent\Attributes\UseResource('NonexistentResource')]
    class MissingAttribute extends Team {}

    #[\Illuminate\Database\Eloquent\Attributes\UseResource(\ModelToResource\DepartmentResource::class)]
    class ParentModel extends \Illuminate\Database\Eloquent\Model {}

    class Child extends ParentModel {}
}

namespace ResourceDiscovery\Models\Nested {
    class Member extends \Illuminate\Database\Eloquent\Model {}
}

namespace ResourceDiscovery\Models\Nested\Member\Member {
    class Member extends \Illuminate\Database\Eloquent\Model {}
}

namespace ResourceDiscovery\Http\Resources {
    class TeamResource extends \Illuminate\Http\Resources\Json\JsonResource {}
    class Team extends \Illuminate\Http\Resources\Json\JsonResource {}
    class MissingAttributeResource extends \Illuminate\Http\Resources\Json\JsonResource {}
    class ChildResource extends \Illuminate\Http\Resources\Json\JsonResource {}
    class ParentModelResource extends \Illuminate\Http\Resources\Json\JsonResource {}
}

namespace ResourceDiscovery\Http\Resources\Nested {
    class Member extends \Illuminate\Http\Resources\Json\JsonResource {}
}

namespace ResourceDiscovery\Http\Resources\Nested\Member\Member {
    class MemberResource extends \Illuminate\Http\Resources\Json\JsonResource {}
}
