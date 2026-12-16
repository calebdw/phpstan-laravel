<?php

declare(strict_types=1);

namespace ModelToResourceLaravel12;

use ResourceDiscovery\Models\Nested\Member\Member\Member;

use function PHPStan\Testing\assertType;

assertType('ResourceDiscovery\Http\Resources\Nested\Member', (new Member())->toResource());
