<?php

namespace ScoutBuilderIntegration;

use App\SearchablePost;

function searchableResult(): mixed
{
    return SearchablePost::query()->searchable();
}

function unsearchableResult(): mixed
{
    return SearchablePost::query()->unsearchable();
}
