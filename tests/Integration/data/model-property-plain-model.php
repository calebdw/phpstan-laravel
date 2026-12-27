<?php

namespace ModelPropertyPlainModel;

use App\User;
use Illuminate\Database\Eloquent\Model;

function plainModel(Model $model): void
{
    $model->getAttribute('company_id');
    $model->setAttribute('company_id', 1);
    $model->isDirty('company_id');
}

/**
 * @template TModel of Model
 * @param TModel $model
 */
function templatedModel(Model $model): void
{
    $model->getAttribute('company_id');
    $model->setAttribute('company_id', 1);
}

abstract class BaseModel extends Model
{
    public function insideModel(): void
    {
        $this->getAttribute('company_id');
    }
}

function concreteModel(User $user): void
{
    $user->getAttribute('company_id');
    $user->setAttribute('company_id', 1);
}

function modelAttributes(Model $model): void
{
    $model->isClean(['company_id', 'another_column']);
    $model->wasChanged('company_id');
    $model->fill(['company_id' => 1]);
}

/** @property int $company_id */
abstract class DocumentedModel extends Model
{
    public function insideModel(): void
    {
        $this->getAttribute('company_id');
        $this->setAttribute('company_id', 1);
        $this->getAttribute('missing_column');
    }
}
