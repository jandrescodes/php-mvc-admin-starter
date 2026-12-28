<div align="center">

<picture>
  <source media="(prefers-color-scheme: dark)" srcset="public/img/brand/logo-horizontal-dark.svg">
  <img src="public/img/brand/logo-horizontal.svg" alt="Gridge" height="56">
</picture>

**A PHP MVC admin starter: authentication, users, roles and permissions, ready to build on.**

[![PHP Version](https://img.shields.io/badge/PHP-8.4.1%2B-blue)](https://php.net)
[![Version](https://img.shields.io/badge/version-4.2.1-green)](CHANGELOG.md)
[![Tests](https://github.com/jandrescodes/php-mvc-admin-starter/actions/workflows/tests.yml/badge.svg)](https://github.com/jandrescodes/php-mvc-admin-starter/actions/workflows/tests.yml)
[![License: MIT](https://img.shields.io/badge/License-MIT-yellow.svg)](LICENSE)

[Features](#features) •
[Quick start](#quick-start) •
[Documentation](#developer-docs) •
[Contributing](#contributing) •
[Security](#security)

![Gridge dashboard](docs/screenshots/dashboard.png)

</div>

**Gridge** is a starting point for PHP applications that need a secure admin panel out of the box. Pure MVC on Composer's PSR-4 autoloading, AdminLTE 4 on Bootstrap 5.3 without jQuery, PDO/MySQL, and no build step.

## Features

**Security**

- Login by email or document number, CSRF protection, session-hijacking checks, inactivity logout and remember-me
- Brute-force lockout per account and per IP, generic failure messages
- Privilege-escalation guards: nobody grants a role or permission they do not hold
- Server-side validation of uploads, prepared statements everywhere, output escaped at the view layer

**Administration**

- Users: full CRUD, profile images, activation, invitation by email (48 h link)
- Roles and permissions: role catalog, direct and role-inherited permissions, zero DB queries per check
- Audit log: append-only record of admin actions, filterable, exportable to Copy / CSV / Excel / PDF / Print

**Interface**

- Metrics dashboard with Chart.js and session cache
- Consistent flat tables (Tabulator): search, filters, column menu, responsive row actions
- Dark mode, accessible forms, custom 403/404/500 pages

**Tooling**

- PHPUnit (unit and integration), PHPStan level 5, Pint, GitHub Actions CI, Dependabot
- Server-side PDF reports (TCPDF) and HTML emails (PHPMailer) carrying the brand

## Screenshots

| Login                                |
| ------------------------------------ |
| ![Login](docs/screenshots/login.png) |

| Users                                |
| ------------------------------------ |
| ![Users](docs/screenshots/users.png) |

| Roles and permissions                |
| ------------------------------------ |
| ![Roles](docs/screenshots/roles.png) |

## Requirements

- PHP 8.4.1+ with **PDO** and **GD** extensions
- MySQL 5.7+ / MariaDB 10.4+
- Apache 2.4+ or Nginx

## Quick start

```bash
# 1. Clone the repository
git clone https://github.com/jandrescodes/php-mvc-admin-starter.git
cd php-mvc-admin-starter

# 2. Install dependencies
composer install

# 3. Import the database
mysql -u root -p < database/schema.sql
mysql -u root -p < database/seeder.sql

# 4. Set up the environment
cp .env.example .env
# Edit .env with your credentials (see Configuration section)

# 5. Make the uploads directory writable by the web server
chmod 777 public/uploads/users
```

Open `http://localhost/php-mvc-admin-starter/` in your browser.

**Default credentials:** `admin@sistema.com` / `admin123`

> **Change this password before exposing the app.** The seeder is for development only.

For all seeded test users and their permissions, see [docs/guides/SEEDING.md](docs/guides/SEEDING.md).

## Configuration `.env`

```env
DB_HOST=localhost
DB_NAME=auth_base
DB_USER=root
DB_PASS=yourpassword
DB_CHARSET=utf8mb4

APP_URL=http://localhost/php-mvc-admin-starter/public
TIMEZONE=America/La_Paz
DEBUG=false
APP_VERSION=4.2.1

# Dashboard cache TTL in seconds (0 to disable)
DASHBOARD_CACHE_TTL=300

# Session & Remember Me
SESSION_LIFETIME=1800
REMEMBER_ME_LIFETIME=2592000
REMEMBER_ME_COOKIE_NAME=remember_me

# Login throttling
LOGIN_MAX_ATTEMPTS=5
LOGIN_LOCKOUT_MINUTES=15

# SMTP Configuration (Optional)
MAIL_HOST=smtp.gmail.com
MAIL_PORT=587
MAIL_USER=your_email@gmail.com
MAIL_PASS=your_app_password
MAIL_FROM=your_email@gmail.com
MAIL_FROM_NAME="Gridge"
```

## Adding a New Module

This project is designed to be extended. To add a module (e.g. `Products`):

1. **Controller** — Create `app/Controllers/ProductController.php` with namespace `App\Controllers`, extending `App\Core\Controller`
2. **Model** — Create `app/Models/Product.php` with namespace `App\Models`, extending `App\Core\Model`
3. **Views** — Create `views/products/index.php`, `create.php`, etc.
4. **Routes** — Add entries to `routes/web.php`:
    ```php
    ['method' => 'GET',  'path' => '/products',        'controller' => 'Product@index',  'middleware' => ['auth', 'perm:products']],
    ['method' => 'POST', 'path' => '/products',        'controller' => 'Product@store',  'middleware' => ['auth', 'perm:products']],
    ['method' => 'GET',  'path' => '/products/create', 'controller' => 'Product@create', 'middleware' => ['auth', 'perm:products']],
    ```
5. **Assets** — Add CSS to `public/css/modules/products/` and JS to `public/js/modules/products/`
6. **Permission** — Insert the permission into the `permissions` table in the database
7. **Menu** — Add the link in `views/layouts/sidebar.php` with a permission check:

```php
<?php if (\App\Core\Auth::hasPermission('products')): ?>
    <li class="nav-item">
        <a href="<?= URL ?>products" class="nav-link">Products</a>
    </li>
<?php endif; ?>
```

Composer's PSR-4 autoloader resolves any class whose namespace matches the directory structure.

## Architecture

```
app/
├── Config/       # Bootstrap: config.php, Connection.php (PDO singleton), phpdotenv init
├── Controllers/  # Feature controllers (flat — no subdirectories)
├── Core/         # Controller.php, Model.php, Router.php, Auth.php, AssetRegistry.php, ErrorHandler.php, helpers.php
├── Middleware/   # AuthMiddleware, GuestMiddleware, PermissionMiddleware
├── Models/       # App\Models
└── Services/     # App\Services (ImageService, MailService, DashboardCache, LoginThrottleService, AuditLogger)
routes/           # web.php — all route definitions
views/            # PHP templates; layouts/header.php, sidebar.php and footer.php wrap content
public/           # Static assets (lib/, core/, plugins/, modules/) + index.php (Front Controller)
vendor/           # Composer dependencies (not committed — run composer install)
```

**Request flow:** All HTTP requests are routed through `public/index.php` via Apache rewriting. `App\Core\Router` matches the URI and method against `routes/web.php`, runs declared middleware (auth, guest, perm:NAME), and dispatches to the controller method. Clean URLs like `/users`, `/users/5/edit`, `/permissions/3` replace the old direct-file access pattern.

## Testing

```bash
# Run all tests
vendor/bin/phpunit

# Unit tests only (no DB required, ~2 s)
vendor/bin/phpunit --testsuite=Unit

# Integration tests (requires a test DB — see below)
vendor/bin/phpunit --testsuite=Integration
```

**Test DB setup (one time):**

```bash
mysql -u root -p -e "CREATE DATABASE php_mvc_admin_starter_test CHARACTER SET utf8;"
cp .env.testing.example .env.testing
# Edit .env.testing with your local DB credentials
```

## Code Quality

```bash
composer lint      # Pint — PSR-12 style check (no changes)
composer lint:fix  # Pint — apply style fixes
composer stan      # PHPStan — static analysis (level 5)
composer check     # lint + stan + full test suite (run before every commit)
```

## Continuous Integration

`.github/workflows/tests.yml` runs three jobs — `quality` (Pint + PHPStan), `unit`, and `integration`
(MySQL 8.0 service container, `.env.testing` generated at runtime — no secrets committed).

Triggered on `pull_request` (any branch) and on `push` to `main` or tags. Docs- and image-only
changes are skipped via `paths-ignore` (css/js changes run, since `quality` verifies `public/` against `npm run assets`); superseded runs on the same ref are cancelled.
[Dependabot](.github/dependabot.yml) opens weekly update PRs for Composer, npm and GitHub Actions.

## Tech Stack

| Layer        | Technology                                                |
| ------------ | --------------------------------------------------------- |
| Backend      | PHP 8.4, PDO, Composer (native PSR-4 autoloading)         |
| Dependencies | PHPMailer, TCPDF, phpdotenv (via Composer)                |
| UI framework | AdminLTE 4, Bootstrap 5.3, Bootstrap Icons                |
| JavaScript   | Vanilla JS, Tabulator, Tom Select, SweetAlert2, Chart.js  |
| Database     | MySQL / MariaDB                                           |
| Testing      | PHPUnit 13 (unit + integration suites, GitHub Actions CI) |
| Quality      | PHPStan (level 5), Laravel Pint (PSR-12), Dependabot      |

## Security

To report a vulnerability, see [SECURITY.md](SECURITY.md). What the app does:

- File uploads validated server-side with `finfo` MIME detection (never trusts `$_FILES['type']`); extension whitelist enforced; `public/uploads/users/.htaccess` blocks PHP execution as defense-in-depth
- Session flash messages (`$_SESSION['message']`, `$_SESSION['welcome_user']`) interpolated into JS via `json_encode()` — immune to `</script>` injection
- Passwords hashed with `password_hash()` (PASSWORD_DEFAULT), minimum 8 characters
- CSRF tokens on all forms and AJAX endpoints; token regenerated after every POST (including error paths on sensitive endpoints); destructive non-AJAX actions use POST routes, never GET
- Prepared statements for all SQL queries
- XSS prevention via `htmlspecialchars()` at the view layer on all output
- Session cookie flags: `httponly`, `SameSite=Lax`, `use_strict_mode`
- Session hijacking protection (IP and User-Agent validation)
- Session ID regeneration on every login and on every remember-me auto-login
- Remember-me cookie: `HttpOnly`, `SameSite=Lax`, `Secure` (HTTPS); token stored as SHA-256 hash, rotated on every use; revoked immediately when the associated account's password is changed (by the user or by an admin)
- Configurable session lifetime via `SESSION_LIFETIME` in `.env`
- Permission cache in session — navigation checks require zero DB queries per page load
- Users cannot deactivate or change the status of their own account
- Privilege-escalation guards — nobody can grant a role or permission they do not hold, a non-admin only manages accounts whose permissions they already have, and system roles/accounts are admin-only
- Sessions are invalidated when the account is deactivated or its password changes (password fingerprint checked on every request)
- Login hardening — generic failure message, constant-ish timing for unknown users, per-IP failure cap; password policy minimum of 8 characters, never trimmed
- Client output escaping — user data shown in SweetAlert dialogs and the audit-log modal is HTML-escaped; `secure` session cookie over HTTPS
- Brute-force protection — account lockout after N failed login attempts (`LOGIN_MAX_ATTEMPTS`); lazy unlock by time or manual admin unlock; locked accounts bypass `password_verify` to prevent timing leaks

## Developer Docs

- [docs/guides/SEEDING.md](docs/guides/SEEDING.md) — seeded users, rerun behavior, and permission matrix
- [docs/guides/ACCESS_CONTROL.md](docs/guides/ACCESS_CONTROL.md) — session guards and permission cache flow
- [docs/guides/AJAX_AND_MODULES.md](docs/guides/AJAX_AND_MODULES.md) — AJAX endpoint and frontend module conventions
- [docs/guides/TESTING.md](docs/guides/TESTING.md) — test suites, DB setup, base classes, fixtures, and conventions
- [docs/guides/FRONTEND_HELPERS.md](docs/guides/FRONTEND_HELPERS.md) — `TableUtils` options, the flat table pattern (`tbl-flat`), row actions, responsive behaviour and accessibility
- [docs/guides/UPGRADE_4.0.md](docs/guides/UPGRADE_4.0.md) — porting views, JS and CSS from 3.x (AdminLTE 3 / jQuery) to 4.0.0

## AI Integration

This project is configured for AI coding assistants like Claude Code. It includes custom skills, MCP server templates, and auto-approval settings.
See [docs/guides/AI_SETUP.md](docs/guides/AI_SETUP.md) for full details on how to use and extend the AI configuration.

## Contributing

Contributions are welcome — bug reports, feature ideas, and pull requests alike.
See [CONTRIBUTING.md](CONTRIBUTING.md) for the full guide, including development setup, code standards, and the PR process.
We follow [Conventional Commits](https://conventionalcommits.org/) and [Semantic Versioning](https://semver.org/).

If you find this project useful, consider giving it a ⭐ on GitHub — it helps others discover it.

## Changelog

See [CHANGELOG.md](CHANGELOG.md) for the full change history.

## License

<div align="center">

MIT — see [LICENSE](LICENSE) for details.

</div>
