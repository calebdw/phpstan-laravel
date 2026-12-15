<?php

namespace ScoutBuilder;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasManyThrough;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Collection as BaseCollection;
use Laravel\Scout\Searchable;

use function PHPStan\Testing\assertType;

class Post extends Model
{
    use Searchable;
}

class ChildPost extends Post {}

class PlainPost extends Model {}

class Article extends Model
{
    use Searchable;
}

/**
 * @template TPost of Post
 * @extends Builder<TPost>
 */
class PostBuilder extends Builder {}

assertType('null', Post::query()->searchable());
assertType('null', Post::query()->unsearchable());
assertType('null', Post::query()->searchable(100));
assertType('null', Post::query()->unsearchable(chunk: null));
assertType('null', ChildPost::query()->searchable());
assertType('null', ChildPost::query()->unsearchable(100));
assertType('*ERROR*', Model::query()->searchable());
assertType('*ERROR*', Model::query()->unsearchable());
assertType('*ERROR*', Post::query()->searchableSync());

/** @param PostBuilder<Post> $query */
function customBuilder(PostBuilder $query): void
{
    assertType('null', $query->searchable());
    assertType('null', $query->unsearchable(chunk: 100));
}

/** @param Builder<Post|Article> $query */
function unionBuilder(Builder $query): void
{
    assertType('null', $query->searchable());
    assertType('null', $query->unsearchable());
}

/**
 * @template TPost of Post
 * @param Builder<TPost> $query
 */
function templateBuilder(Builder $query): void
{
    assertType('null', $query->searchable());
    assertType('null', $query->unsearchable());
}

/** @param Builder<Post|PlainPost> $query */
function nonSearchableUnionBuilder(Builder $query): void
{
    assertType('*ERROR*', $query->searchable());
    assertType('*ERROR*', $query->unsearchable());
}

/**
 * @param Collection<int, Post> $models
 * @param BaseCollection<int, Post> $baseModels
 */
function collectionMacros(Collection $models, BaseCollection $baseModels): void
{
    assertType('mixed', $models->searchable());
    assertType('mixed', $models->unsearchable());
    assertType('mixed', $models->searchableSync());
    assertType('mixed', $models->unsearchableSync());
    assertType('mixed', $baseModels->searchable());
    assertType('mixed', $baseModels->unsearchable());
    assertType('mixed', $baseModels->searchableSync());
    assertType('mixed', $baseModels->unsearchableSync());
}

/**
 * @param HasManyThrough<Post, PlainPost, Article> $through
 * @param HasMany<Post, PlainPost> $many
 */
function relationMacros(HasManyThrough $through, HasMany $many): void
{
    assertType('null', $through->searchable());
    assertType('null', $through->unsearchable(chunk: 100));
    assertType('null', $many->searchable(100));
    assertType('null', $many->unsearchable());
    assertType('*ERROR*', $through->searchableSync());
    assertType('*ERROR*', $through->unsearchableSync());
}
