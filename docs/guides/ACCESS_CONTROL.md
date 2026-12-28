# Access Control and Session Flow

This document summarizes how authentication, session validation, remember-me, and permission checks work in the project.

## Request guard flow

All requests pass through `public/index.php`, which boots the session and CSRF helpers. The `App\Core\Router` runs middleware before dispatching to a controller method:

1. `AuthMiddleware::handle()` — if no active session, attempts auto-login via remember-me cookie; otherwise validates timeout and anti-hijacking, then calls `Auth::refreshPermissionsIfStale()`.
2. `GuestMiddleware::handle()` — attempts auto-login via remember-me cookie before checking session; redirects authenticated users away from guest-only pages (login, forgot-password).
3. `PermissionMiddleware::handle($name)` — calls `Auth::hasPermission($name)`; returns a 403 view on failure.

Middleware is declared per route in `routes/web.php`:

```php
['method' => 'GET', 'path' => '/users', 'controller' => 'User@index', 'middleware' => ['auth', 'perm:users']],
```

## Auth hub — `App\Core\Auth`

All authentication, session, and remember-me concerns are centralised in the static class `App\Core\Auth`. No instantiation needed.

| Method                                       | Description                                                                                                         |
| -------------------------------------------- | ------------------------------------------------------------------------------------------------------------------- |
| `Auth::check()`                              | Returns `true` if a valid authenticated session exists                                                              |
| `Auth::id()`                                 | Returns the current user's ID or `null`                                                                             |
| `Auth::user()`                               | Returns current user array (`id`, `name`, `email`, `role`, `image`) or `null`                                       |
| `Auth::isAdmin()`                            | Returns `true` if `$_SESSION['user_is_admin']` is `true` (set from `roles.is_system`)                               |
| `Auth::hasPermission(string $name)`          | Checks session cache; `'*'` grants all (admins)                                                                     |
| `Auth::permissions()`                        | Returns the full permission name array from session                                                                 |
| `Auth::login(array $user, array $permNames)` | Regenerates session ID, writes all session keys, caches permissions                                                 |
| `Auth::logout()`                             | Reads user ID from session, clears remember-me cookie, destroys the session                                         |
| `Auth::checkTimeout()`                       | Destroys session and returns `false` if idle > `SESSION_LIFETIME`; fail-closed if `last_access` key missing         |
| `Auth::checkSecurity()`                      | Destroys session and returns `false` if IP or User-Agent changed; fail-closed if keys missing                       |
| `Auth::checkAccountState()`                  | Destroys session and returns `false` if the account is no longer active or its password hash changed (`pw_fp`)      |
| `Auth::syncPasswordFingerprint(?string $hash)` | Re-syncs `pw_fp` after a password change made from the current session (keeps it alive); uses the given hash, else reads it from the DB |
| `Auth::canGrantPermissionIds(array $ids)`    | `true` for admins; for everyone else only if they hold every permission in `$ids`                                   |
| `Auth::canManageUser(array $target)`         | `true` for admins; otherwise only if the target's effective permissions (role + direct) are a subset of the actor's |
| `Auth::reloadPermissions()`                  | Rebuilds the session permission cache from the DB (role + direct) and re-reads the role flags — used after a self-edit |
| `Auth::refreshPermissionsIfStale()`          | Reloads permission cache and role flags (`user_is_admin`, `user_role`) from DB if `permissions_updated_at` is newer than session timestamp |
| `Auth::issueRememberCookie(int $userId, ?string $passwordHash)` | Generates token, stores SHA-256 hash in DB, sets cookie; with `$passwordHash`, only while the password is still that one |
| `Auth::attemptRememberLogin()`               | Validates cookie token, auto-logs in, rotates token                                                                 |
| `Auth::clearRememberCookie(int $userId)`     | NULLs DB token, expires cookie                                                                                      |

## Session keys written at login

| Key                | Value                                                                                     |
| ------------------ | ----------------------------------------------------------------------------------------- |
| `user_id`          | `int` — primary key                                                                       |
| `user_name`        | `string` — first name                                                                     |
| `user_email`       | `string`                                                                                  |
| `user_role`        | `string` — role display name (from `roles.name`)                                          |
| `user_is_admin`    | `bool` — derived from `roles.is_system`                                                   |
| `user_image`       | `string` — avatar path                                                                    |
| `user_permissions` | `string[]` — union of direct + role permissions; `['*']` for admins                       |
| `permissions_ts`   | `string` — `Y-m-d H:i:s` timestamp used for stale-check                                   |
| `pw_fp`            | `string` — SHA-256 of the password hash at login; detects password changes made elsewhere |
| `last_access`      | `int` — Unix timestamp for inactivity timeout                                             |
| `ip`               | `string` — client IP for anti-hijacking                                                   |
| `user_agent`       | `string` — User-Agent for anti-hijacking                                                  |

## Session security controls

Implemented in `App\Core\Auth` (called by `AuthMiddleware`):

- Session cookie hardening (`httponly`, `SameSite=Lax`, `use_strict_mode`, and `secure` when the request is HTTPS) — set in `public/index.php` before `session_start()`
- Inactivity timeout via `Auth::checkTimeout()` — reads `SESSION_LIFETIME` from `.env` (default: 1800 s). Fail-closed: a session without `last_access` is destroyed immediately.
- Anti-hijacking validation via `Auth::checkSecurity()` (IP + User-Agent). Fail-closed: a session without `ip` or `user_agent` is destroyed immediately.

- Account-state validation via `Auth::checkAccountState()`: a deactivated account, or one whose password hash differs from the `pw_fp` captured at login (admin edit, reset, change from another session), loses its session on the next request. A session without `pw_fp` (created before this control) adopts the current fingerprint once.

If validation fails and no valid remember-me cookie exists, the user is redirected to login and receives a session message. `AuthMiddleware` starts a fresh session before storing that message, because the checks above destroy the old one.

## Remember Me

Implemented in `App\Core\Auth`. Controlled by three `.env` variables:

| Variable                  | Default       | Description                                   |
| ------------------------- | ------------- | --------------------------------------------- |
| `SESSION_LIFETIME`        | `1800`        | Seconds of inactivity before session expires  |
| `REMEMBER_ME_LIFETIME`    | `2592000`     | Seconds the persistent cookie lives (30 days) |
| `REMEMBER_ME_COOKIE_NAME` | `remember_me` | Cookie name                                   |

**How it works:**

1. User checks "Remember me" on login → `AuthController` calls `Auth::issueRememberCookie($userId, $passwordHash)`; nothing is issued if the password changed since it was verified.
2. A 64-char hex token is generated with `random_bytes(32)`; its SHA-256 hash is stored in `users.remember_token` with an expiry in `users.remember_token_expires`. The plain token goes into the cookie.
3. On every request without an active session, `AuthMiddleware` calls `Auth::attemptRememberLogin()`:
    - Reads the cookie, hashes it, looks up `users` where `remember_token = hash AND expires > NOW() AND status = 1`.
    - On match: calls `Auth::login()` to rebuild the session (including the permission UNION), then **rotates** the token to mitigate cookie theft. Also calls `Auth::refreshPermissionsIfStale()` before returning.
    - On no match: clears the stale cookie and returns `false`.
4. On logout: `Auth::logout()` reads the user ID from session internally, NULLs the DB columns, expires the cookie, then destroys the session.

**Security properties:**

- Token never stored in plain text in DB — only SHA-256 hash.
- Token rotated on every successful auto-login.
- Cookie: `HttpOnly` (no XSS), `SameSite=Lax` (mitigates CSRF), `Secure` flag set when HTTPS is detected.
- Deactivated users (`status = 0`) and pending users (`status = 2`) cannot auto-login — the query filters `status = 1`.
- Expired tokens ignored via `NOW()` comparison in the query.
- **Token revoked on password change** — `User::updatePassword()` calls `clearRememberToken($id)` after every successful password hash update, regardless of whether the change was initiated by the user or an admin. This prevents a stolen cookie from remaining valid after a password reset.

**DB columns in `users`:**

```sql
remember_token         CHAR(64)  NULL DEFAULT NULL
remember_token_expires DATETIME  NULL DEFAULT NULL
```

## Login throttling (brute-force protection)

Implemented in `App\Services\LoginThrottleService` + `App\Models\User`. Controlled by two `.env` variables:

| Variable                | Default | Description                         |
| ----------------------- | ------- | ----------------------------------- |
| `LOGIN_MAX_ATTEMPTS`    | `5`     | Consecutive failures before lockout |
| `LOGIN_LOCKOUT_MINUTES` | `15`    | Minutes the account stays locked    |

**How it works:**

1. `AuthController::login()` resolves the user row via `User::findByEmail()` or `User::findByDocumentNumber()` **before** calling `password_verify`. A document number is unique only together with its document type, so when two accounts share the number `findByDocumentNumber()` returns `false` (nothing is guessed) and those accounts sign in by email.
2. If the user exists, `LoginThrottleService::isLocked()` evaluates `locked_until` vs `NOW()` (lazy — no write). If locked, the request is rejected with the same generic message used for a wrong password; the stored hash is not checked (only the dummy hash is verified, to keep the same cost).
3. On a credential failure (wrong password), `LoginThrottleService::registerFailure()` calls `User::recordFailure()` — a single UPDATE that increments `login_attempts` and sets `locked_until` when the threshold is reached. Non-existent emails do not generate any DB write.
4. On a successful login, `LoginThrottleService::clearOnSuccess()` resets all three throttle columns to their defaults. If the stored hash is outdated (`password_needs_rehash`), `User::rehashPasswordIfNeeded()` saves a new one before the remember-me cookie is issued and `Auth::syncPasswordFingerprint()` receives that exact hash to keep the current session alive. The write is conditional on the stored hash still being the verified one: if the password changed in the meantime nothing is written, no remember-me cookie is issued and the next request closes the session; the account's other sessions and remembered devices are closed once. A failed rehash does not block the login.
5. **Lazy unlock** — `locked_until` is evaluated on the next attempt. No cron job required. Once `locked_until ≤ NOW()`, `getLockStatus()` returns `locked=false`.

**Forgot-password throttle:** `POST /forgot-password` creates a token and sends an email at most once per user every `PasswordResetController::RESET_COOLDOWN_MINUTES` (2). Inside the window nothing is created or sent, and the response is the same generic one (`PasswordReset::recentlyRequested()`).

**Admin manual unlock:**

- `POST /users/{id}/unlock-login` (middleware: `auth + perm:users`) → `UserController::unlockLoginAjax()`.
- `views/users/show.php` conditionally shows a "Locked until HH:MM" badge and an "Unlock Login" button when `locked_until > NOW()`.
- JS handler in `show-user.js` uses `AlertUtils.confirm` → `ToastUtils.loadingWithMinTime` → `location.reload()`.

**DB columns in `users`:**

```sql
login_attempts  INT      NOT NULL DEFAULT 0
locked_until    DATETIME NULL     DEFAULT NULL
last_attempt_at DATETIME NULL     DEFAULT NULL
```

**Security properties:**

- Locked accounts are never checked against their real hash; they verify the dummy hash, so they take as long as an unknown account.
- Non-existent emails do not touch the per-account counters, and the failure message is identical (`Incorrect credentials or account temporarily locked.`) for unknown user, wrong password and locked account. A dummy `password_verify` against a fixed hash equalises timing for unknown users; that hash (`AuthController::DUMMY_HASH`) must use the same cost as `PASSWORD_DEFAULT`, otherwise response time reveals which accounts exist. An existing account whose hash has an older bcrypt cost verifies faster, so every rejected sign-in of it spends the difference (`LoginThrottleService::compensateTiming()`); the hash itself is upgraded on its next successful login. Known accounts still do a few more database writes than unknown ones, which this does not equalise.
- **Per-IP cap:** `AuthController` rejects the attempt when `ActivityLog::countRecentFailedLogins()` finds ≥ 30 `login_failed` rows from the same `REMOTE_ADDR` in the last 15 minutes (`IP_MAX_FAILURES` / `IP_WINDOW_MINUTES`). It covers attempts against non-existent accounts, which the per-account counter cannot see. Behind a reverse proxy `REMOTE_ADDR` is the proxy's address, so restore the client IP at the web-server level or the cap would lock everyone out together.
- The login identifier is truncated to 100 characters before it is logged, and the password is never trimmed.
- Lockout by account is a known DoS vector; mitigated by admin manual unlock and configurable lockout duration.

---

## Permission model

Permissions are cached in session at login and checked via `Auth::hasPermission(string $name)`.

### Two levels of assignment

```
roles ──┐
        ├── role_permissions ──► permissions   ← "this ROLE can do X"
        │
users ──┼── user_permissions ──► permissions   ← "this USER specifically can do X"
        │
        └── role_id ──► roles                  ← "this user belongs to role Y"
```

- `user_permissions` — direct per-user permission overrides.
- `role_permissions` — permissions inherited by all users of a role.
- At login and on cache refresh, `Auth` computes `array_unique(merge(direct, from_role))` and stores the result in `$_SESSION['user_permissions']`.
- Admins (role with `is_system = 1`) always get `['*']` — `hasPermission()` returns `true` for any name without iterating the array.

### System roles (`is_system = 1`)

- `Auth::isAdmin()` reads `$_SESSION['user_is_admin']`, which is set from `roles.is_system` at login — not from the role name. The role can be freely renamed.
- Roles with `is_system = 1` cannot be deactivated or deleted via the UI (`RoleController` enforces this server-side). Only an administrator may edit, toggle or change the permissions of a system role, and only an administrator may assign it or manage accounts that hold it.

### Privilege boundaries (grant only what you hold)

Holding `users`, `roles` or `permissions` does not make someone an administrator, so the controllers prevent those modules from becoming an escalation path:

| Action                                                           | Rule                                                                                         | Where                                                          |
| ---------------------------------------------------------------- | -------------------------------------------------------------------------------------------- | -------------------------------------------------------------- |
| Edit / change status / unlock / resend invitation for a user     | Target's effective permissions must be a subset of the actor's (`Auth::canManageUser()`)     | `UserController`                                               |
| Assign a role (create or change) or direct permissions to a user | Actor must hold every permission granted (`Auth::canGrantPermissionIds()`)                   | `UserController::save()/update()`                              |
| Assign a system role                                             | Admin only                                                                                   | `UserController`                                               |
| Add permissions to a role                                        | Actor must hold the added permissions; system roles are admin-only                           | `RoleController::syncPermissions()`                            |
| Remove permissions from a role                                   | Actor must hold the removed active permissions; inactive assignments are kept                | `RoleController::syncPermissions()`, `Role::syncPermissions()` |
| Assign / revoke a permission to a user                           | Target must not be an admin; actor must hold the permission when assigning                   | `PermissionController::assignUser()/revokeUser()`              |
| Rename a permission                                              | Admin only (the name is the key checked by `perm:NAME`)                                      | `PermissionController::update()`                               |
| Activate / deactivate a permission                               | Admin only; current status is read from the DB (never from POST)                             | `PermissionController::toggleStatus()`                         |
| Toggle a user's status                                           | Current status is read from the DB (never from POST); pending users and oneself are rejected | `UserController::toggleUserStatus()`                           |

The user and role lists also tell the client what each row allows: `manage` per row (users: derived from `Auth::canManageUser()`; roles: `admin || !is_system`, built in `RoleController` from `role.is_system`). The tables draw only the permitted buttons; the server-side rules above stay the real barrier. Updating, toggling or syncing a role that does not exist answers `Role not found.`

`POST /users/update` replaces the user's direct permissions only when the request carries `permissions[]` or the `permissions_submitted=1` marker the edit form adds (an all-unchecked form posts neither list nor values, so the marker is what distinguishes "clear all" from "field omitted").

Validation always runs **before** any write (DB or image upload), so a rejected request changes nothing. An invitation token only works while the account is still `STATUS_PENDING`: a deactivated account is not reactivated by accepting it.

`check-email`, `check-document` (`perm:users`), `Role@checkName` (`perm:roles`) and `Permission@checkName` (`perm:permissions`) require the module permission, so they cannot be used to enumerate accounts.

## Permission cache refresh contract

Permission changes are cached in session and refreshed when stale.

- Session value: `$_SESSION['permissions_ts']`
- DB value: `users.permissions_updated_at`
- Refresh trigger: `Auth::refreshPermissionsIfStale()` — called by `AuthMiddleware` on every authenticated request — compares both values and reloads the UNION from DB if the DB timestamp is newer. The same reload rewrites `user_is_admin` and `user_role` from the current role, so an administrator who is demoted stops being one on their next request.
- `User::update()` bumps `permissions_updated_at` by itself when `role_id` changes.
- `Permission::updateStatus()` bumps it (in the same transaction) for every user that holds the permission directly or through a role, so deactivating a permission takes effect without a new login.

**After changing direct user permissions:** call `$userModel->updatePermissionsTimestamp($userId)`.

**After changing role permissions:** call `$userModel->updatePermissionsTimestamp($uid)` for **every user** of that role — `Role::getUserIdsByRole($roleId)` returns the list. `RoleController::syncPermissions()` already does this automatically.

## User status values

`users.status` is a `tinyint` with three values:

| Value | Constant                | Login | Reset password   | Remember-me cookie |
| ----- | ----------------------- | ----- | ---------------- | ------------------ |
| `0`   | `User::STATUS_INACTIVE` | ❌    | ❌ (generic msg) | ❌                 |
| `1`   | `User::STATUS_ACTIVE`   | ✅    | ✅               | ✅                 |
| `2`   | `User::STATUS_PENDING`  | ❌    | ❌ (generic msg) | ❌                 |

Pending users are created via the invitation flow. `AuthController::login()` blocks status 2 before `Auth::login()` is called.

## Application permissions reference

| Permission name    | Module      | Description                                                                |
| ------------------ | ----------- | -------------------------------------------------------------------------- |
| `profile`          | Profile     | Access to own profile and password changes                                 |
| `admin`            | Global      | General administration — granted to all system-role users (`*`)            |
| `users`            | Users       | Full user management (CRUD, activation, unlock)                            |
| `permissions`      | Permissions | Create, edit, and assign/revoke permissions                                |
| `roles`            | Roles       | Create, edit, and manage role↔permission assignments                       |
| `audit_log`        | Audit Log   | Read-only access to the activity/audit log                                 |
| `audit_log_export` | Audit Log   | Download the audit log as a server-generated PDF (`GET /audit-log/export`) |

> Administrators (role with `is_system = 1`) receive `['*']` in session — `hasPermission()` returns `true` for **any** permission name without requiring explicit assignment.

## Practical pattern

For any new protected route, declare middleware in `routes/web.php`:

```php
// Requires authentication only
['method' => 'GET', 'path' => '/profile', 'controller' => 'User@profile', 'middleware' => ['auth']],

// Requires authentication + named permission
['method' => 'GET', 'path' => '/products', 'controller' => 'Product@index', 'middleware' => ['auth', 'perm:products']],
```

Within the controller method, CSRF is validated through the base `Controller` helper:

```php
$this->csrfCheck();               // validates CSRF; returns JSON 403 for AJAX or redirects
```

Views and layouts can gate nav items and action buttons directly:

```php
<?php if (\App\Core\Auth::hasPermission('users')): ?>
    <a href="<?= URL ?>users">Users</a>
<?php endif; ?>
```
