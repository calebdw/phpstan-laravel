<?php

namespace ModelPropertyPlainModelTypes;

use Illuminate\Database\Eloquent\Model;

use function PHPStan\Testing\assertType;

function plainModel(Model $model): void
{
    assertType('mixed', $model->getAttribute('company_id'));
    assertType('mixed', $model->getAttribute('another_column'));
    assertType('mixed', $model->setAttribute('company_id', 1));
}

/**
 * @template TModel of Model
 * @param TModel $model
 */
function templatedModel(Model $model): void
{
    assertType('mixed', $model->getAttribute('company_id'));
}
