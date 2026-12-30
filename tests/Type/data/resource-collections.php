<?php

declare(strict_types=1);

namespace ResourceCollections {

    use Illuminate\Database\Eloquent\Attributes\UseResource;
    use Illuminate\Database\Eloquent\Attributes\UseResourceCollection;
    use Illuminate\Database\Eloquent\Collection as EloquentCollection;
    use Illuminate\Database\Eloquent\Model;
    use Illuminate\Http\Resources\Json\JsonResource;
    use Illuminate\Http\Resources\Json\ResourceCollection;
    use Illuminate\Pagination\CursorPaginator;
    use Illuminate\Pagination\LengthAwarePaginator;
    use Illuminate\Pagination\Paginator;
    use Illuminate\Support\Collection;

    use function PHPStan\Testing\assertType;

    final class DepartmentResource extends JsonResource {}
    final class OtherResource extends JsonResource {}

    interface Marker {}

    #[UseResource(DepartmentResource::class)]
    class Department extends Model {}

    class ChildDepartment extends Department {}
    class Unknown extends Model {}

    #[UseResource(OtherResource::class)]
    class Other extends Model {}

    #[UseResource(DepartmentResource::class)]
    class CustomModelDiscovery extends Model
    {
        protected function guessResource(): JsonResource
        {
            return new OtherResource($this);
        }
    }

    #[UseResourceCollection(Departments::class)]
    #[UseResource(OtherResource::class)]
    class Attributed extends Model {}

    #[UseResourceCollection(GenericDepartments::class)]
    class GenericAttributed extends Model {}

    /**
     * @template TIndex of array-key
     * @extends ResourceCollection<TIndex, DepartmentResource>
     */
    class GenericDepartments extends ResourceCollection
    {
        public $collects = DepartmentResource::class;
    }

    /** @extends ResourceCollection<int, DepartmentResource> */
    class Departments extends ResourceCollection
    {
        public $collects = DepartmentResource::class;
    }

    class CustomFactoryResource extends JsonResource
    {
        public static function collection($resource): Departments
        {
            return new Departments($resource);
        }
    }

    class CustomNewCollectionResource extends JsonResource
    {
        protected static function newCollection($resource): Departments
        {
            return new Departments($resource);
        }
    }

    class UnexecutedFactoryResource extends JsonResource
    {
        public static function collection($resource): Departments
        {
            throw new \LogicException('Resource factories must not run during analysis.');
        }
    }

    class UnexecutedNewCollectionResource extends JsonResource
    {
        protected static function newCollection($resource): Departments
        {
            throw new \LogicException('Resource factories must not run during analysis.');
        }
    }

    /** @extends Collection<int, Department> */
    class CustomCollection extends Collection {}

    /** @extends Collection<int, Department> */
    class OverriddenCollection extends Collection
    {
        public function toResourceCollection(?string $resourceClass = null): Departments
        {
            return new Departments($this);
        }
    }

    /** @extends Collection<int, Department> */
    class CustomDiscovery extends Collection
    {
        protected function guessResourceCollection(): Departments
        {
            return new Departments($this);
        }
    }

    /** @extends Collection<int, Department> */
    class CustomAttributeResolver extends Collection
    {
        protected function resolveResourceFromAttribute(string $class): ?string
        {
            return OtherResource::class;
        }
    }

    /** @extends Collection<int, Department> */
    class CustomEmptiness extends Collection
    {
        public function isEmpty(): bool
        {
            return true;
        }
    }

    /** @extends Collection<int, Department> */
    class CustomFirst extends Collection
    {
        public function first(?callable $callback = null, $default = null): mixed
        {
            throw new \LogicException('Collection discovery hooks must not run during analysis.');
        }
    }

    /** @extends Collection<int, Department> */
    class CustomAttributeHook extends Collection
    {
        protected function newResourceCollectionFromAttributes(string $class): ?ResourceCollection
        {
            throw new \LogicException('Collection discovery hooks must not run during analysis.');
        }
    }

    function nullsafe(?Department $department): void
    {
        assertType('Illuminate\Http\Resources\Json\ResourceCollection<(int|string), ResourceCollections\DepartmentResource>|null', $department?->newCollection()->toResourceCollection());
    }

    /**
     * @param Collection<int, Department> $departments
     * @param Collection<string, Department> $keyed
     * @param EloquentCollection<int, Department> $eloquent
     * @param Paginator<int, Department> $simple
     * @param LengthAwarePaginator<int, Department> $pages
     * @param CursorPaginator<int, Department> $cursor
     * @param Collection<int, Attributed> $attributed
     * @param Collection<int, Unknown> $unknownModels
     * @param Collection<int, ChildDepartment> $children
     * @param Collection<int, Department|Unknown> $uncertain
     * @param class-string<DepartmentResource>|class-string<OtherResource> $resourceClasses
     * @param class-string<JsonResource> $unknownResource
     * @param Collection<int, Other> $others
     * @param Collection<int, array{id: int}> $arrays
     * @param Collection<int, Department>&Marker $marked
     * @param Collection<int, Department&Marker> $markedModels
     * @param Department&Marker $markedModel
     * @param Collection<string, GenericAttributed> $genericCollections
     */
    function test(
        Collection $departments,
        Collection $keyed,
        EloquentCollection $eloquent,
        Paginator $simple,
        LengthAwarePaginator $pages,
        CursorPaginator $cursor,
        Collection $attributed,
        Collection $unknownModels,
        Collection $children,
        Collection $uncertain,
        CustomCollection $custom,
        OverriddenCollection $overridden,
        CustomDiscovery $customDiscovery,
        string $resourceClasses,
        string $unknownResource,
        bool $condition,
        Collection $others,
        Collection $arrays,
        Collection $marked,
        Collection $markedModels,
        Department $markedModel,
        Collection $genericCollections,
    ): void {
        assertType('Illuminate\Http\Resources\Json\ResourceCollection<int, ResourceCollections\DepartmentResource>', $departments->toResourceCollection());
        assertType('Illuminate\Http\Resources\Json\ResourceCollection<string, ResourceCollections\DepartmentResource>', $keyed->toResourceCollection());
        assertType('Illuminate\Http\Resources\Json\ResourceCollection<int, ResourceCollections\DepartmentResource>', $eloquent->toResourceCollection());
        assertType('Illuminate\Http\Resources\Json\ResourceCollection<int, ResourceCollections\DepartmentResource>', $simple->toResourceCollection());
        assertType('Illuminate\Http\Resources\Json\ResourceCollection<int, ResourceCollections\DepartmentResource>', $pages->toResourceCollection());
        assertType('Illuminate\Http\Resources\Json\ResourceCollection<int, ResourceCollections\DepartmentResource>', $cursor->toResourceCollection());
        assertType('Illuminate\Http\Resources\Json\ResourceCollection<int, ResourceCollections\DepartmentResource>', $custom->toResourceCollection());
        assertType('Illuminate\Http\Resources\Json\ResourceCollection<int, ResourceCollections\DepartmentResource>', $marked->toResourceCollection());
        assertType('Illuminate\Http\Resources\Json\ResourceCollection<int, ResourceCollections\DepartmentResource>', $markedModels->toResourceCollection());
        assertType('ResourceCollections\DepartmentResource', $markedModel->toResource());
        assertType('Illuminate\Http\Resources\Json\ResourceCollection<int, ResourceCollections\DepartmentResource>', $attributed->toResourceCollection());
        assertType('Illuminate\Http\Resources\Json\ResourceCollection<string, ResourceCollections\DepartmentResource>', $genericCollections->toResourceCollection());
        assertType('ResourceCollections\Departments', $overridden->toResourceCollection());
        assertType('ResourceCollections\Departments', $overridden->toResourceCollection(OtherResource::class));
        assertType('Illuminate\Http\Resources\Json\ResourceCollection', $customDiscovery->toResourceCollection());
        assertType('Illuminate\Http\Resources\Json\ResourceCollection', $unknownModels->toResourceCollection());
        assertType('Illuminate\Http\Resources\Json\ResourceCollection', $children->toResourceCollection());
        assertType('Illuminate\Http\Resources\Json\ResourceCollection', $uncertain->toResourceCollection());

        assertType('Illuminate\Http\Resources\Json\AnonymousResourceCollection<int, ResourceCollections\DepartmentResource>', $departments->toResourceCollection(DepartmentResource::class));
        assertType('Illuminate\Http\Resources\Json\AnonymousResourceCollection<string, ResourceCollections\OtherResource>', $keyed->toResourceCollection(resourceClass: OtherResource::class));
        assertType('Illuminate\Http\Resources\Json\AnonymousResourceCollection<int, ResourceCollections\DepartmentResource>', $simple->toResourceCollection(DepartmentResource::class));
        assertType('Illuminate\Http\Resources\Json\AnonymousResourceCollection<int, ResourceCollections\DepartmentResource>', $pages->toResourceCollection(DepartmentResource::class));
        assertType('Illuminate\Http\Resources\Json\AnonymousResourceCollection<int, ResourceCollections\DepartmentResource>', $cursor->toResourceCollection(DepartmentResource::class));
        assertType('Illuminate\Http\Resources\Json\AnonymousResourceCollection<int, ResourceCollections\DepartmentResource>', $customDiscovery->toResourceCollection(DepartmentResource::class));
        assertType('Illuminate\Http\Resources\Json\AnonymousResourceCollection<int, ResourceCollections\DepartmentResource>', $unknownModels->toResourceCollection(DepartmentResource::class));
        assertType('Illuminate\Http\Resources\Json\AnonymousResourceCollection<int, ResourceCollections\DepartmentResource>|Illuminate\Http\Resources\Json\AnonymousResourceCollection<int, ResourceCollections\OtherResource>', $departments->toResourceCollection($resourceClasses));
        assertType('Illuminate\Http\Resources\Json\AnonymousResourceCollection<int, ResourceCollections\OtherResource>|Illuminate\Http\Resources\Json\ResourceCollection<int, ResourceCollections\DepartmentResource>', $departments->toResourceCollection($condition ? OtherResource::class : null));
        assertType('Illuminate\Http\Resources\Json\ResourceCollection', $departments->toResourceCollection($unknownResource));
        assertType('ResourceCollections\Departments', $departments->toResourceCollection(CustomFactoryResource::class));
        assertType('ResourceCollections\Departments', $departments->toResourceCollection(CustomNewCollectionResource::class));
        assertType('ResourceCollections\Departments', $departments->toResourceCollection(UnexecutedFactoryResource::class));
        assertType('ResourceCollections\Departments', $departments->toResourceCollection(UnexecutedNewCollectionResource::class));

        assertType('Illuminate\Http\Resources\Json\AnonymousResourceCollection<int, ResourceCollections\DepartmentResource>', DepartmentResource::collection($departments));
        assertType('Illuminate\Http\Resources\Json\AnonymousResourceCollection<string, ResourceCollections\DepartmentResource>', DepartmentResource::collection(resource: $keyed));
        assertType('Illuminate\Http\Resources\Json\AnonymousResourceCollection<int, ResourceCollections\DepartmentResource>', DepartmentResource::collection($pages));
        assertType("Illuminate\Http\Resources\Json\AnonymousResourceCollection<'first', ResourceCollections\DepartmentResource>", DepartmentResource::collection(['first' => new Department()]));
        assertType('ResourceCollections\Departments', CustomFactoryResource::collection($departments));
        assertType('ResourceCollections\Departments', CustomNewCollectionResource::collection($departments));
        assertType('ResourceCollections\Departments', UnexecutedNewCollectionResource::collection($departments));
        assertType('Illuminate\Http\Resources\Json\AnonymousResourceCollection<int, ResourceCollections\DepartmentResource>|Illuminate\Http\Resources\Json\AnonymousResourceCollection<int, ResourceCollections\OtherResource>', $resourceClasses::collection($departments));
        assertType('Illuminate\Http\Resources\Json\AnonymousResourceCollection', $unknownResource::collection($departments));
        assertType('Illuminate\Http\Resources\Json\AnonymousResourceCollection<int, ResourceCollections\DepartmentResource>', $arrays->toResourceCollection(DepartmentResource::class));
        assertType('Illuminate\Http\Resources\Json\ResourceCollection', $departments->toResourceCollection('MissingResource'));
        assertType('Illuminate\Http\Resources\Json\ResourceCollection', $departments->toResourceCollection($condition ? DepartmentResource::class : 'MissingResource'));

        $resources = $departments->toResourceCollection();
        assertType('Illuminate\Support\Collection<int, ResourceCollections\DepartmentResource>|null', $resources->collection);
        assertType('ArrayIterator<int, ResourceCollections\DepartmentResource>', $resources->getIterator());

        assertType('Illuminate\Http\Resources\Json\ResourceCollection<*NEVER*, *NEVER*>', (new Collection([]))->toResourceCollection());
        assertType('Illuminate\Http\Resources\Json\AnonymousResourceCollection<*NEVER*, ResourceCollections\DepartmentResource>', (new Collection([]))->toResourceCollection(DepartmentResource::class));
        assertType('Illuminate\Http\Resources\Json\ResourceCollection', (new CustomAttributeResolver())->toResourceCollection());
        assertType('Illuminate\Http\Resources\Json\ResourceCollection', (new CustomEmptiness())->toResourceCollection());
        assertType('Illuminate\Http\Resources\Json\ResourceCollection', (new CustomFirst())->toResourceCollection());
        assertType('Illuminate\Http\Resources\Json\ResourceCollection', (new CustomAttributeHook())->toResourceCollection());
        assertType('Illuminate\Http\Resources\Json\AnonymousResourceCollection<int, ResourceCollections\DepartmentResource>', (new CustomAttributeHook())->toResourceCollection(DepartmentResource::class));

        $selected = $condition ? $departments : $overridden;
        assertType('Illuminate\Http\Resources\Json\ResourceCollection<int, ResourceCollections\DepartmentResource>', $selected->toResourceCollection());
        assertType('Illuminate\Http\Resources\Json\AnonymousResourceCollection<int, ResourceCollections\DepartmentResource>', ($condition ? $departments : $others)->toResourceCollection(DepartmentResource::class));
        assertType('Illuminate\Http\Resources\Json\ResourceCollection<int, ResourceCollections\DepartmentResource>', (new Collection([new CustomModelDiscovery()]))->toResourceCollection());

        foreach ($resources as $key => $resource) {
            assertType('int', $key);
            assertType('ResourceCollections\DepartmentResource', $resource);
        }
    }

    /**
     * @param Collection<int, \ResourceCollectionDiscovery\Models\Project> $projects
     * @param Collection<int, \ResourceCollectionDiscovery\Models\Report> $reports
     * @param Collection<int, \ResourceCollectionDiscovery\Models\Alternate> $alternates
     * @param Collection<int, \ResourceCollectionDiscovery\Models\Attributed> $attributed
     * @param Collection<int, \ResourceCollectionDiscovery\Models\MissingAttribute> $missing
     * @param Collection<int, Department|\ResourceCollectionDiscovery\Models\Report> $models
     * @param Collection<int, \ResourceCollectionDiscovery\Models\CustomNames> $customNames
     */
    function discovery(Collection $projects, Collection $reports, Collection $alternates, Collection $attributed, Collection $missing, Collection $models, Collection $customNames): void
    {
        assertType('Illuminate\Http\Resources\Json\ResourceCollection<int, ResourceCollections\DepartmentResource>', $projects->toResourceCollection());
        assertType('Illuminate\Http\Resources\Json\ResourceCollection<int, ResourceCollectionDiscovery\Http\Resources\ReportResource>', $reports->toResourceCollection());
        assertType('Illuminate\Http\Resources\Json\ResourceCollection<int, ResourceCollections\OtherResource>', $alternates->toResourceCollection());
        assertType('Illuminate\Http\Resources\Json\ResourceCollection<int, ResourceCollections\DepartmentResource>', $attributed->toResourceCollection());
        assertType('Illuminate\Http\Resources\Json\ResourceCollection<int, ResourceCollections\DepartmentResource>', $missing->toResourceCollection());
        assertType('Illuminate\Http\Resources\Json\ResourceCollection<int, ResourceCollectionDiscovery\Http\Resources\ReportResource>|Illuminate\Http\Resources\Json\ResourceCollection<int, ResourceCollections\DepartmentResource>', $models->toResourceCollection());
        assertType('Illuminate\Http\Resources\Json\ResourceCollection', $customNames->toResourceCollection());
    }
}

namespace ResourceCollectionDiscovery\Models {
    class Project extends \Illuminate\Database\Eloquent\Model {}
    class Report extends \Illuminate\Database\Eloquent\Model {}
    class Alternate extends \Illuminate\Database\Eloquent\Model {}

    #[\Illuminate\Database\Eloquent\Attributes\UseResource(\ResourceCollections\DepartmentResource::class)]
    class Attributed extends \Illuminate\Database\Eloquent\Model {}

    #[\Illuminate\Database\Eloquent\Attributes\UseResourceCollection('MissingResourceCollection')]
    #[\Illuminate\Database\Eloquent\Attributes\UseResource(\ResourceCollections\DepartmentResource::class)]
    class MissingAttribute extends \Illuminate\Database\Eloquent\Model {}

    class CustomNames extends \Illuminate\Database\Eloquent\Model
    {
        public static function guessResourceName(): array
        {
            throw new \LogicException('Resource naming hooks must not run during analysis.');
        }
    }
}

namespace ResourceCollectionDiscovery\Http\Resources {
    /** @extends \Illuminate\Http\Resources\Json\ResourceCollection<int, \ResourceCollections\DepartmentResource> */
    class ProjectResourceCollection extends \Illuminate\Http\Resources\Json\ResourceCollection
    {
        public $collects = \ResourceCollections\DepartmentResource::class;
    }

    /** @extends \Illuminate\Http\Resources\Json\ResourceCollection<int, \ResourceCollections\OtherResource> */
    class ProjectCollection extends \Illuminate\Http\Resources\Json\ResourceCollection
    {
        public $collects = \ResourceCollections\OtherResource::class;
    }

    class ReportResource extends \Illuminate\Http\Resources\Json\JsonResource {}
    class AlternateResource extends \Illuminate\Http\Resources\Json\JsonResource {}

    /** @extends \Illuminate\Http\Resources\Json\ResourceCollection<int, \ResourceCollections\OtherResource> */
    class AlternateCollection extends \Illuminate\Http\Resources\Json\ResourceCollection
    {
        public $collects = \ResourceCollections\OtherResource::class;
    }

    /** @extends \Illuminate\Http\Resources\Json\ResourceCollection<int, \ResourceCollections\OtherResource> */
    class AttributedCollection extends \Illuminate\Http\Resources\Json\ResourceCollection
    {
        public $collects = \ResourceCollections\OtherResource::class;
    }
}
