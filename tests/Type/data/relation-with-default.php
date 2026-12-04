<?php

namespace RelationWithDefault;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\Relations\HasOneThrough;
use Illuminate\Database\Eloquent\Relations\MorphOne;
use Illuminate\Database\Eloquent\Relations\MorphTo;

use function PHPStan\Testing\assertType;

class Related extends Model
{
    public int $id;
}

class Owner extends Model
{
    /** @return HasOne<Related, $this> */
    public function compatible(): HasOne
    {
        return $this->hasOne(Related::class)->withDefault();
    }

    /** @return BelongsTo<Related, $this, Related> */
    public function related(): BelongsTo
    {
        return $this->belongsTo(Related::class)->withDefault();
    }

    /** @return HasOne<Related, $this, Related> */
    public function one(): HasOne
    {
        return $this->hasOne(Related::class)->withDefault();
    }

    /** @return MorphOne<Related, $this, Related> */
    public function image(): MorphOne
    {
        return $this->morphOne(Related::class, 'imageable')->withDefault();
    }

    /** @return MorphTo<Model, $this, Model> */
    public function target(): MorphTo
    {
        return $this->morphTo()->withDefault();
    }

    /** @return HasOneThrough<Related, Related, $this, Related> */
    public function throughRelated(): HasOneThrough
    {
        return $this->hasOneThrough(Related::class, Related::class)->withDefault();
    }
}

/**
 * @param BelongsTo<Related, Owner> $belongsTo
 * @param HasOne<Related, Owner> $hasOne
 * @param MorphOne<Related, Owner> $morphOne
 * @param MorphTo<Related, Owner> $morphTo
 * @param HasOneThrough<Related, Model, Owner> $through
 */
function test(BelongsTo $belongsTo, HasOne $hasOne, MorphOne $morphOne, MorphTo $morphTo, HasOneThrough $through, Owner $owner): void
{
    assertType('RelationWithDefault\Related|null', $belongsTo->getResults());
    assertType('RelationWithDefault\Related', $belongsTo->withDefault(true)->getResults());
    assertType('RelationWithDefault\Related', $belongsTo->withDefault()->getResults());
    assertType('RelationWithDefault\Related', $hasOne->withDefault()->getResults());
    assertType('RelationWithDefault\Related', $morphOne->withDefault()->getResults());
    assertType('RelationWithDefault\Related', $morphTo->withDefault()->getResults());
    assertType('RelationWithDefault\Related', $through->withDefault()->getResults());
    assertType('RelationWithDefault\Related', $through->withDefault(callback: true)->getResults());
    assertType('RelationWithDefault\Related|null', $through->withDefault(false)->getResults());
    assertType('RelationWithDefault\Related|null', $hasOne->withDefault(false)->getResults());
    assertType('RelationWithDefault\Related|null', $morphOne->withDefault([])->getResults());
    assertType('RelationWithDefault\Related|null', $morphTo->withDefault(false)->getResults());
    assertType('RelationWithDefault\Related|null', $belongsTo->withDefault(false)->getResults());
    assertType('RelationWithDefault\Related|null', $belongsTo->withDefault([])->getResults());
    assertType('RelationWithDefault\Related', $belongsTo->withDefault(['name' => 'Guest'])->getResults());
    assertType('RelationWithDefault\Related', $belongsTo->withDefault(fn () => null)->getResults());
    assertType('RelationWithDefault\Related', $belongsTo->withDefault()->where('id', 1)->getResults());
    assertType('Illuminate\Database\Eloquent\Collection<int, RelationWithDefault\Related>', $hasOne->withDefault()->get());
    assertType('RelationWithDefault\Related|null', $hasOne->withDefault()->first());
    assertType('RelationWithDefault\Related', $owner->related);
    assertType('RelationWithDefault\Related', $owner->one);
    assertType('RelationWithDefault\Related', $owner->image);
    assertType('Illuminate\Database\Eloquent\Model', $owner->target);
    assertType('RelationWithDefault\Related', $owner->throughRelated);
    assertType('RelationWithDefault\Related|null', $owner->compatible);
}

/**
 * @param BelongsTo<Related, Owner> $relation
 * @param array<string, mixed> $attributes
 * @param non-empty-array<string, mixed> $nonEmpty
 */
function dynamicDefaults(BelongsTo $relation, bool $enabled, array $attributes, array $nonEmpty): void
{
    assertType('RelationWithDefault\Related|null', $relation->withDefault($enabled)->getResults());
    assertType('RelationWithDefault\Related|null', $relation->withDefault($attributes)->getResults());
    assertType('RelationWithDefault\Related', $relation->withDefault($nonEmpty)->getResults());

    $relation->withDefault();
    assertType('RelationWithDefault\Related', $relation->getResults());
    $relation->withDefault(false);
    assertType('RelationWithDefault\Related|null', $relation->getResults());
}

/**
 * @template TRelated of Model
 * @param BelongsTo<TRelated, Owner> $relation
 * @return TRelated
 */
function genericDefault(BelongsTo $relation): Model
{
    return $relation->withDefault()->getResults();
}

/**
 * @param BelongsTo<Related|Owner, Owner> $relation
 * @param BelongsTo<Related, Owner>|HasOne<Owner, Related> $alternatives
 */
function unionDefaults(BelongsTo $relation, BelongsTo|HasOne $alternatives): void
{
    assertType('RelationWithDefault\Owner|RelationWithDefault\Related', $relation->withDefault()->getResults());
    assertType('RelationWithDefault\Owner|RelationWithDefault\Related', $alternatives->withDefault()->getResults());
    assertType('RelationWithDefault\Owner|RelationWithDefault\Related', genericDefault($relation));
}
