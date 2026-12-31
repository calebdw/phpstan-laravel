# Authentication

Name the guard when your code needs a particular guard's behavior:

```php
Auth::guard('web')->login($user);
auth('web')->logout();
```

The extension resolves named guards from your application, including custom
guards registered with `Auth::extend()`. An enum case names a guard the same
way Laravel reads it: by its backing value, or by its name for a pure enum.

```php
Auth::guard(Guard::Web)->login($user);
```

## Unnamed guards

`Auth::guard()`, `auth()->guard()` and `guard(null)` return the union of
configured guard types, not just the configured default. The authentication
middleware can call `Auth::shouldUse()` to change the active guard at runtime;
the extension does not infer that state from routes or controllers.

For example, when your application configures both session and token guards,
an unnamed guard may not support `login()` or `logout()`. Name the session guard,
or narrow the active guard before calling stateful methods:

```php
use Illuminate\Contracts\Auth\StatefulGuard;

$guard = auth()->guard();

if ($guard instanceof StatefulGuard) {
    $guard->logout();
}
```

Dynamic guard names also cover every configured guard. Nullable names include
the unnamed case. An unresolved guard falls back to the `Guard` contract,
without assuming that it implements `StatefulGuard`.

`Auth::user()`, `$request->user()` and an unnamed guard's `user()` cover the
configured authentication models. Name a guard to narrow the user model.

`auth()` and `auth(null)` return the authentication manager, not a guard.
`auth('web')` returns the named guard.

This is a compatibility change from typing unnamed guards as the boot-time
default. Existing session-only calls may need an explicit guard name or a
`StatefulGuard` check.
