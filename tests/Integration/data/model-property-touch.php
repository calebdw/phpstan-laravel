<?php

use App\User;

User::query()->touch('missing_column');
User::query()->touch(['updated_at', 'missing_column']);
User::query()->touch();
User::query()->touch(null);
User::query()->touch('updated_at');
User::query()->touch(['created_at', 'updated_at']);
