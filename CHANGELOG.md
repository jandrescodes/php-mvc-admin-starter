# Changelog

All notable changes to this project will be documented in this file.

The format is based on [Keep a Changelog](https://keepachangelog.com/en/1.0.0/),
and this project adheres to [Semantic Versioning](https://semver.org/spec/v2.0.0.html).

## [Unreleased]

### Changed

- SweetAlert2 11.26.26 → 11.26.28 (copied to `public/`).

## [4.3.0] - 2026-12-28

Minimum PHP raised to 8.4.1, password hash upgrade on sign-in and dependency updates.

### Changed

- **Breaking:** the minimum PHP version is now 8.4.1; servers on PHP 8.2 or 8.3 are no longer supported. Upgrade PHP on the server before deploying this version. CI runs on PHP 8.4.
- PHPMailer 7.4.1 → 7.5.0 (maintenance release).
- AdminLTE 4.10.4 → 4.10.5 (copied to `public/`).
- PHPUnit 11 → 13.5, Laravel Pint 1.30.4 → 1.33 and PHPStan 2.4.0 → 2.4.1 (development only).

### Security

- Sign-in: the dummy password check for unknown users uses the same bcrypt cost as `PASSWORD_DEFAULT` (12 since PHP 8.4), and locked accounts and rejected sign-ins of accounts with an older hash cost take the same bcrypt work, so response time does not reveal which accounts exist. Stored hashes with an older cost are regenerated on the next successful login; when that happens, the account's other sessions and remembered devices are closed once.
- Sign-in: the hash upgrade never overwrites a password changed at the same moment, and no session or remember-me cookie stays valid for the replaced password.
- The seeded demo users ship with cost-12 password hashes (same passwords).
- Laravel Pint 1.33 includes the fix for GHSA-x3fj-vxgr-g763 (arbitrary file write outside the project through `pint.json`; development only).

### Upgrade notes

- Put the server on PHP 8.4.1 or later (with PDO and GD) **before** deploying this version, then run `composer install --no-dev`.
- Accounts created before this version have an older password hash: on their next sign-in it is regenerated, which closes their other sessions and remembered devices once.
- No database changes. Existing installations may set `APP_VERSION=4.3.0` in their `.env`.

## [4.2.1] - 2026-12-11

Dependency security update (PHPMailer) and frontend library patch bumps.

### Security

- PHPMailer 7.2.0 → 7.4.1, which fixes eight advisories: header injection through attachment names, address names, DKIM parameters and MIME sub-parts, an SMTP input-buffer issue, malformed punycoded addresses and a `html2text()` regex problem.

### Changed

- phpstan 2.3.5 → 2.4.0 and phpdotenv 5.8.0 → 5.8.1.
- AdminLTE 4.10.1 → 4.10.4 and SweetAlert2 11.26.25 → 11.26.26 (copied to `public/`; the other AdminLTE-aligned libraries are unchanged).

## [4.2.0] - 2026-12-11

Product name and brand identity (Gridge), security and consistency fixes found in an audit, and an audit-log index.

### Added

- Product name **Gridge** (interface, emails, PDF metadata, manifest, `MAIL_FROM_NAME` default and logo wordmark). The repository and package keep the `php-mvc-admin-starter` name; existing installs may update `MAIL_FROM_NAME` in their `.env`.
- Brand identity: four-tile symbol (three granted permissions, one pending) in `public/img/brand/` — colour and dark-theme variants, small-size cut and horizontal lockup. It replaces the placeholder logo in the sidebar, the mobile navbar, the sign-in / password / invitation pages and the error pages.
- The audit log PDF carries the logo in its header, and the password-reset and invitation emails use the brand colour and embed the logo (inline attachment, so it shows even when `APP_URL` is not public).
- Favicon set (`favicon.ico`, `favicon.svg`, `apple-touch-icon.png`, 192/512 and maskable icons) and `site.webmanifest`, also in `public/img/brand/`, linked from every layout through `views/layouts/favicons.php`.
- `SECURITY.md` with the private vulnerability reporting process, and a README reorganised around a quick start and grouped features.

### Changed

- Composer resolves against PHP 8.2 (`config.platform.php`), so `composer update` cannot pick pint or phpunit versions that need PHP 8.3.
- Submenu items in the side menu are indented one level, and the footer text is centered on phones.
- New test that fails when a route outside the public allowlist lacks `auth`, or a module route lacks its `perm:*`.
- The "events today" count of the audit log uses a date range instead of `DATE(created_at)`, so it can use the `created_at` index.
- New `idx_al_ip_created (ip_address, created_at)` index on `activity_logs` for the per-IP failed-login throttle that runs on every login attempt.

### Removed

- Dead code: the legacy email/document login helpers, `User::updateImage`, `Controller::{param, requireLogin, requirePermission}`, `Permission::getUsersWithoutFormatted` and its route `GET /permissions/get-users-without`.
- Five unused images from `public/img/` (`AdminLTELogo.png`, `avatar.png`, `e-commerce_logo.png`, `producto_default.png`, `whatsapp.jpg`).

### Fixed

- On phones (≤ 576 px) the side menu items were centered and the submenu arrow sat next to the label: the 44 px touch-target rule turned `.app-sidebar .nav-link` into a centered `inline-flex`. The menu now keeps AdminLTE's left-aligned `flex` layout and only gets the minimum height.
- An administrator who is demoted loses the admin flag on their next request (it used to stay in the session until logout), and changing a user's role bumps `permissions_updated_at`.
- Activating or deactivating a permission is admin-only, reads the current status from the database and invalidates the cache of every user that holds it, directly or through a role. Role status toggles also read the status from the database.
- The setup guide no longer copies a default avatar that does not exist in `public/img/` (it already ships in `public/uploads/users/`).
- Changing your avatar deletes the old file only after the update succeeds, and a failed user creation removes the uploaded image. The permission detail page no longer reads a `position` column that does not exist.
- `POST /forgot-password` creates a token and sends an email at most once every 2 minutes per user; the response stays the same.
- Sign-in by document number no longer picks an arbitrary account when two document types share the number: it matches nothing and those accounts sign in by email.
- Internal errors no longer reach the user: a database failure in a model leaves a generic message (the detail goes to `error_log`), a failed connection answers a generic 500, and uncaught exceptions render the 500 page (JSON for AJAX). `?module[]=x` on the audit log no longer raises a `TypeError`. Account profile output is escaped in the view.

### Upgrade notes

There is no migration system. Existing installations must add the index by hand (and may set `APP_VERSION=4.2.0` and `MAIL_FROM_NAME` in their `.env`):

```sql
ALTER TABLE activity_logs ADD KEY idx_al_ip_created (ip_address, created_at);
```

## [4.1.0] - 2026-11-17

Flat table style rolled out to every listing, plus two shared table fixes.

### Changed

- Users, Roles, Permissions, Audit Log and the permission detail lists use the flat table style (`tbl-flat` / `tbl-card`): a single toolbar in the card header (search, status filter, Reports and Columns icon menus, create button), footer with info, rows selector and pager (first/last buttons, compact indicator on mobile). Row actions collapse into a menu on phones.
- Users list shows each user's avatar and flags system roles with a "System" badge.
- Log Out button in the header uses the danger outline variant.

### Fixed

- The `#` counter column restarted at 1 on every page; it now continues across pages.
- Tables rendered rows taller than their content with a blank gap below (fixed only by paging); rows are re-measured once fonts and final column widths are ready.

## [4.0.0] - 2026-11-08

Migration to AdminLTE 4 / Bootstrap 5.3 without jQuery. Major release: every screen has new markup and the frontend stack changed (AdminLTE 3 / Bootstrap 4 / jQuery / DataTables / Select2 / Font Awesome out; Tabulator / Tom Select / Bootstrap Icons in). Business behaviour and routes are unchanged, apart from the role and CSRF fixes listed under Fixed. The `3.x` tags remain on AdminLTE 3.

### Removed

- jQuery, jQuery Validate, DataTables (with its Buttons, JSZip and pdfmake files), Select2, iCheck, Moment, Bootstrap 4 and Font Awesome, plus `common-datatable.js`, `common-validate.js` and `webfonts.css`. Nothing in `views/` or `public/js/` uses jQuery any more.
- The working documents of the migration (class, jQuery, plugin and `data-*` inventories, research reports, icon map and the earlier "do not migrate" plan).

### Changed

- `AssetRegistry` maps rewritten for the new stack (`tabulator`, `tom-select`, `export`, `chart`); the `datatables`, `select2` and `validate` keys are gone.
- CI: the `quality` job installs Node 22, runs `npm ci && npm run assets`, fails if `public/` differs from the lockfile (`git diff --exit-code -- public/`) and runs `scripts/check-asset-paths.php`; css/js changes no longer skip CI.
- Dependabot now covers npm, with the AdminLTE-aligned libraries grouped and held until AdminLTE itself is bumped.
- Layouts rewritten for AdminLTE 4: `header.php` (`app-header`, user menu, `data-lte-color-mode="off"`), `sidebar.php` (`app-sidebar`, treeview, Bootstrap Icons), `footer.php` (`app-footer`, script order Bootstrap → AdminLTE → OverlayScrollbars → SweetAlert2), `auth.php` and `error.php` as standalone pages. Bootstrap 4 and Font Awesome are no longer loaded by any layout.
- Theme switch writes `data-bs-theme` (anti-FOUC is the only inline script of each layout); the toggle icon is chosen by CSS, which removes the moon→sun flicker on every page load.
- `baseUrl` / `csrfToken` now come from `<meta>` tags instead of inline scripts; flash messages and the welcome popup go through a hidden `#flash-data` element handled in `sweetalert-utils.js`, with the `<noscript>` alert kept.
- `errors.css` reduced to the `[data-tone]` colours for both themes; `errors-dark.css` is deleted.
- `common-utils.js`: the password toggle is a delegated vanilla listener (accepts `fa-` and `bi-` icons); `ajaxRequest`, `initializeSelect2` and the duplicated `showToast` are gone.
- `ui-components.js` rewritten without jQuery: Tom Select (`maxOptions: null`, `allowEmptyOption`, no `dropdownParent`) and one delegated Bootstrap 5 tooltip on `<body>`.
- `sweetalert-utils.js` passes `theme: 'dark'|'light'` from `data-bs-theme` on every call (`SwalTheme`) and uses button colours with ≥ 4.5:1 contrast (`#0a58ca`, `#b02a37`).
- Every screen migrated to AdminLTE 4 / Bootstrap 5 without jQuery: roles, permissions (with assign/revoke), users (list, create, edit, detail, profile), audit log, dashboard and the four auth pages. Tables use Tabulator with DataTables-style controls (Show N entries, Search, Reports/Columns, Showing…, Bootstrap paginator), a `#` row counter instead of ids, and a responsive `+`/`−` collapse control; every `<select>` uses Tom Select; validation is native through `FormValidator`; AJAX goes through `Http`.
- Row actions follow the viewer's permissions: the server sends `manage` per row (users; roles: `admin || !is_system`) and the table only draws the allowed buttons.
- Dashboard charts use the Chart.js 4 API and rebuild when `data-bs-theme` changes; the audit log filters by date with native inputs and its PDF export is the server-side one.
- Cards stacked in one column take `mb-4` (Bootstrap 5 dropped the card margin) and tabbed cards use `card-outline-tabs` painted from `--lte-card-variant-bg` in `ui-components.css`.
- Styles on the new stack: `dark-mode.css` keys on `[data-bs-theme="dark"]` and keeps only the shared `--dm-*` tokens, the tuned accent colours (small-box, modal headers, buttons through `--bs-btn-*`), autofill and `.bg-light`; the DataTables, Select2 and SweetAlert2 patches and everything AdminLTE 4 already themes (navbar, sidebar, pagination, tabs, links, `img-thumbnail`, list groups) are gone.
- `--dm-success` is now `#008060` and `--dm-danger` `#c0392b` so white text on them reaches 4.5:1 (it was 2.45:1 and 3.82:1); the login primary is `#0069d9` (white text 5.22:1, it was 3.98:1) and the login button paints through `--bs-btn-*` so the dark-theme tone applies.
- `ui-components.css` reduced to what Bootstrap 5 / AdminLTE 4 do not cover: tooltips are coloured through `--bs-tooltip-bg` (arrow included; lighter in dark so it does not blend with the page), Tom Select takes its text, chips and dropdown border from the theme, and the Select2, Bootstrap 4 tooltip-arrow, `input-group-append`, `fa-spinner`, `.main-footer` and unused `border-md-*` rules were removed. Dashboard: small-box numbers inherit the card colour (Bootstrap 5 headings are near-black) and the redundant row-hover rule is gone.
- `AuditLogController::index` still sends every row as JSON; measured 600 B/row (30 B gzip): 20 043 rows = 12.1 MB (603 KB gzip). Accepted risk, documented in `AGENTS.md`.

### Fixed

- Dark theme: Tom Select text and selected chips were unreadable (`#343a40` on a dark control), modal headers ignored the tuned accent colours (the rules targeted `.modal-header.bg-*` but the views use `text-bg-*`), and the dashboard small-box numbers had poor contrast.
- Role permission sync no longer deletes the inactive permissions assigned to a role: the form only lists active ones, so `Role::syncPermissions` now replaces only the active ones (`INSERT IGNORE`) and inactive assignments come back when the permission is reactivated.
- A non-admin can no longer remove permissions they do not hold from a role: `RoleController::syncPermissions` applies the same "nobody grants what they do not hold" rule when removing as when assigning (`You cannot remove permissions you do not hold.`).
- The roles list no longer runs one query per role to read its permissions (`Role::getAssignedPermissionIdsByRole`), and `toggleStatus` / `syncPermissions` answer `Role not found.` for a missing role.
- Removed the unused native Tabulator footer rules from `table.css` (every table draws its own `info` / `pager`).
- Accessibility (axe-core 4.11, light and dark, no violations): Tom Select gives its visible control the accessible name of the `<label>` and hides the original `<select>`; the Tabulator grid exposes `rowgroup`/`presentation` roles for its body; headings follow one `h1` → `h2` card title → `h3` hierarchy, with dashboard figures and alerts no longer drawn as headings; several low-contrast colours (sidebar submenu, code in modal headers and tables, user-menu button, small-box footers in dark mode) were fixed.
- Sortable table headers can be focused and sorted with Enter or Space (Tabulator draws them as non-focusable `div`s).
- Row-action buttons in the users and permissions tables reach the 44 px touch size on phones again, and the dashboard small-box footer no longer grows there.
- A rejected CSRF token answers "Your session has expired. Reload the page and try again." (AJAX, 403) or "Invalid security token. Please try again." (plain request); creating or editing a role from the modal returns the new `csrf_token` so a second request can follow without reloading.

### Added

- Frontend dependencies come from Composer (`almasaeed2010/adminlte` 4.10.1, dev only) and npm (`package.json`, pinned versions, `.nvmrc`); `npm run assets` (`scripts/sync-assets.mjs`) copies them into `public/` without a bundler and the copy is versioned.
- Bootstrap 5.3.8, Bootstrap Icons 1.13.1, OverlayScrollbars 2.16.0, Tabulator 6.6.1, Tom Select 2.6.2, Chart.js 4.5.1, SweetAlert2 11.26.25, jsPDF 4.2.1, jspdf-autotable 5.0.9 and SheetJS 0.20.3 (from `cdn.sheetjs.com`; the npm package has two CVEs) in `public/`.
- `.gitattributes` with `export-ignore` for `package*.json`, `.nvmrc`, `scripts/`, `docs/`, `specs/`, `deliverables/` and `tests/`.
- `scripts/check-asset-paths.php`.
- `docs/schema.md`, the persistent data structures derived from `database/schema.sql`; `docs/` is now `guides/`, `screenshots/`, `constitution.md`, `roadmap.md` and `schema.md`.
- `public/js/core/http.js` (`Http.get/post/request`): `fetch` with `X-Requested-With`, `URLSearchParams`, the current CSRF token and JSON/error handling; it updates the `csrf-token` meta and hidden inputs when a response carries `csrf_token`. Loaded by `footer.php` and `auth.php`.
- `public/js/core/form-validator.js` (`FormValidator.init/reset`): native validation with Bootstrap 5 `.is-invalid` / `.invalid-feedback`, `equalTo`, `remote` uniqueness (`fetch` + debounce + `AbortController`) and AJAX submit with a spinner; no duplicate AdminLTE `<id>-error`.
- `public/js/core/table-utils.js` (`TableUtils`): Tabulator defaults (pagination, natural sort, Spanish texts), escaped formatters, global search, column-visibility dropdown and Copy / CSV / Print / Excel / PDF export with page-numbered footer.

## [3.18.1] - 2026-10-27

Security hardening patch (audit + browser verification). No schema changes.

### Security

- **Stored XSS** — the header, SweetAlert titles/dialogs (`escapeHtml()` in `sweetalert-utils.js`), the audit-log detail modal (reachable by unauthenticated visitors through the failed-login identifier), the revoke-permission dialog and the file-input label no longer interpret user data as HTML.
- **Privilege escalation** — `Auth::canGrantPermissionIds()` and `Auth::canManageUser()`: nobody grants a role or permission they do not hold; a non-admin only edits, toggles, unlocks or re-invites accounts whose effective permissions they already have; system roles and accounts are admin-only (`UserController`, `RoleController`, `PermissionController`). Renaming a permission is admin-only.
- **Session invalidation** — `Auth::checkAccountState()` (called by `AuthMiddleware`) ends a session when the account is deactivated or its password changed; `Auth::syncPasswordFingerprint()` keeps the session of the user who changed their own password.
- **Login** — a single generic failure message (no user/lock enumeration), dummy `password_verify` for unknown users, per-IP failure cap (30 in 15 min), identifier truncated to 100 characters, passwords no longer trimmed, array inputs no longer cause a 500; `DEBUG` branch that revealed unregistered emails in the forgot-password flow removed.
- `check-email`, `check-document`, `Role@checkName` and `Permission@checkName` now require their module permission.
- `secure` flag on the session cookie over HTTPS; `.env.example` ships `DEBUG=false`.
- Accepting an invitation no longer reactivates an account that an admin deactivated; user status is read from the DB instead of the POST.

### Changed

- Minimum password length is 8 everywhere (model validation, profile and update forms).
- `UserController::update()` validates role, permissions and password **before** writing, so a rejected request no longer leaves partial changes or deletes the user's current image.
- Business rejections in the role/permission AJAX endpoints return HTTP 200 with `success:false` so the UI shows the real reason.
- Uploads are stored relative to the project (`public/uploads/users`) instead of the working directory.

### Added

- **Tests** — `AuthPrivilegeTest` (privilege boundaries, account-state invalidation, permission reload), `ActivityLog::countRecentFailedLogins` cases, and a non-string case for `verifyCSRFToken()`.

### Fixed

- Editing a user through `POST /users/update` without a permissions list wiped the user's direct permissions. The edit form now sends `permissions_submitted=1`; without that field or `permissions[]` the existing direct permissions are kept, and an explicitly empty form still clears them.
- Changing the password from the profile ended in a 404 with the session still open (JS did `GET /logout`); it now POSTs with a fresh CSRF token.
- Editing your own user wiped the role-inherited permissions from the session until the next login.
- The "session no longer valid" notice was lost because the session was destroyed before storing it.
- A password ending in a space was rejected in the admin edit form.
- Removed the unrouted `ProfileController::updatePasswordAjax()`.

## [3.18.0] - 2026-09-09

### Added

- **Server-side PDF export of the audit log** (`GET /audit-log/export`) — generated with TCPDF via the new `App\Services\AuditLogPdfExporter` (owns the `\TCPDF` subclass `App\Services\Pdf\ReportDocument`). Respects the active index filters, caps at 5000 rows (truncated report flags the cap), UTF-8 via `dejavusans`, paginated brand header + `Pagina N de M` footer. Gated by the new `audit_log_export` permission (Administrator `*`, plus a direct assignment to the `sofia.mendoza` seeded user — the Auditor role does **not** inherit it).
- **`ActivityLog::getAll()` limit parameter** — `getAll(array $filters = [], ?int $limit = null)`, positional `LIMIT` bound as `PARAM_INT`.

### Changed

- **TCPDF pinned to `^6.11`** — replaces the `^7.0` constraint. The 7.x series is a deprecated compatibility shim delegating to `tecnickcom/tc-lib-pdf ^8` that implements only ~24 of 293 methods and ships no fonts (built by a `post-install-cmd` requiring `fontforge`, unbuildable in CI). `new TCPDF()` throws under 7.x; 6.11.4 bundles the full `dejavusans` font set and works.
- **`ActivityLog::getAll()`** now supports a row cap (used by the PDF exporter).

## [3.17.0] - 2026-08-31

Developer tooling and CI efficiency pass. No runtime behaviour changes for end users.

### Added

- **PHPStan** (`phpstan/phpstan` `^2.2`, `require-dev`) at **level 5** — config in `phpstan.neon`, analyses `app/` and `routes/`, excludes `app/Config/config.php`. Runtime constants defined at bootstrap (`URL`, `APP_VERSION`, `APP_BASE_PATH`) are declared in `phpstan-constants.php` (loaded via `scanFiles`) and listed under `dynamicConstantNames` so PHPStan does not narrow them to literal values.
- **Laravel Pint** (`laravel/pint` `^1.30`, `require-dev`) — `pint.json` with the `psr12` preset, excludes `views/` (HTML-heavy templates).
- **`.editorconfig`** — UTF-8, LF, final newline, 4-space indent (2 for `yml`/`yaml`/`json`/`neon`).
- **`.github/dependabot.yml`** — weekly update PRs for `composer` and `github-actions` (limit 5 each).
- **Composer scripts** — `lint` (`pint --test`), `lint:fix` (`pint`), `stan` (`phpstan analyse`), and `check` (runs `lint` + `stan` + `test`).
- **CI `quality` job** in `.github/workflows/tests.yml` — runs Pint (`--test`) and PHPStan on every triggered run, no DB required.

### Changed

- **CI triggers** (`.github/workflows/tests.yml`) — `push` now only runs on `main` and tags; feature branches are covered by the `pull_request` event instead, removing the duplicate push+PR run. Added `paths-ignore` (docs, `public/css`/`js`/`img`, `LICENSE`, `.gitignore`) and a `concurrency` group that cancels superseded runs on the same ref.
- **GitHub Actions** — `actions/checkout` bumped `v4` → `v5` (drops the Node 20 deprecation warning).
- **Code style** — 22 files under `app/`, `tests/`, `routes/` reformatted to PSR-12 via Pint (whitespace, brace position, argument spacing, unused-import removal). No logic changes.
- **`composer.json`** — `require-dev` and `psr-4` blocks reformatted by Composer on dependency add.
- **`AGENTS.md` is now the single source of truth** for setup, architecture, and every coding convention (previously split and partly duplicated between `AGENTS.md` and `CLAUDE.md`). `CLAUDE.md` is reduced to an `@AGENTS.md` import plus Claude Code–specific notes (memory, skills, MCP). Deep-dive material stays in `docs/`. References in `PROMPTS.md`, `CONTRIBUTING.md`, and `.claude/skills/code-review/SKILL.md` updated accordingly.

### Fixed

- **`app/Config/Connection.php`** — `catch (PDOException)` was placed after `catch (Exception)`, making it unreachable (`PDOException extends Exception`). Database connection failures reported the generic "Configuration error" message instead of the DB-specific one. Catch order corrected. _(Found by PHPStan.)_
- **`app/Core/helpers.php`** — removed a dead `$value === null` branch in `env()` (`$_ENV[...] ?? $_SERVER[...] ?? getenv()` can never yield `null`). _(Found by PHPStan.)_

## [3.16.1] - 2026-07-24

UI audit pass (via the `impeccable` skill) over `dashboard`, `users`, `permissions`, `roles`, and `audit-log`, plus an app-wide dark-mode verification in-browser.

### Added

- **`public/css/modules/{users,permissions,roles,audit-log}/*.css`** — each of these four modules previously had no dedicated CSS file. All four now define `≥44×44px` touch targets for their icon-only table-action buttons (`.btn-sm` inside `.btn-group`/`.btn-detail`) on mobile (`≤576px`), wired through the 5th `$module_styles` parameter of `Controller::render()`, which none of the four controllers were passing before.
- **`public/css/modules/dashboard/dashboard.css`** — extracted the inline `style="height:260px; position:relative;"` used on the three Chart.js canvases into a `.chart-container` class.
- **Dark-mode override for `.bg-light` / `thead.thead-light`** (`public/css/core/dark-mode.css`) — these Bootstrap utility classes previously stayed light-gray under `html.dark-mode`, producing a light rectangle inside an otherwise dark page. Now resolve to `--dm-bg-alt`/`--dm-text`/`--dm-border`. Covers all four existing usages: the dashboard's "Recently Registered Users" table header, the read-only fields in `users/update.php`, the info-box in `users/show.php`, and the Description block in `audit-log/_modal-detail.php`.

### Changed

- **Dashboard** — the "Show access metrics" toggle changed from an `<a href="#">` to a `<button>` with `aria-expanded`/`aria-controls`. Table row hover no longer uses a `border-left` accent (banned side-stripe pattern); replaced with a background tint. All chart/UI animations now respect `prefers-reduced-motion`. Chart.js colors (`index-dashboard.js`) are read from `--dm-success/-danger/-warning/-primary` in dark mode via a new `getChartColors()` helper instead of hardcoded hex, mirroring the existing `applyChartTheme()` pattern for axis/legend text.
- **Users** — `create.php`, `update.php`, and `profile.php` now use the shared `[data-password-toggle]` handler (`common-utils.js`) for every password field instead of hand-rolled `#togglePassword`-style JS; `profile.php` previously had no show/hide toggle at all on its three password fields. Removed the now-redundant toggle JS from `create-user.js`/`update-user.js`.
- **Permissions** — `detail.php`'s inline `<script>` (`const permissionId = <?= $permissionId; ?>;`) replaced with a `data-permission-id` attribute on `#tablePermissionDetail`, read by `detail-permission.js` — no view in the project should have inline `<script>` per existing convention. `modalAssignUser` now has `aria-labelledby`, matching `modalPermission`.
- **Roles** — the `fa-stack` avatar icon in `detail.php` now carries `aria-hidden` at the wrapping `<span>` instead of needing it duplicated on both inner `<i>` icons.
- **Audit Log** — the Description block in `_modal-detail.php` no longer uses a `border-left border-info` side-stripe (banned pattern); replaced with `bg-light rounded p-2`. The date-range filter's calendar icon changed from an inline `onclick="...showPicker()"` on a non-interactive `<div>` (the only inline-`onclick` in the entire `views/` tree) to a `<button data-picker-target aria-label>` with a delegated click handler in `index-audit.js`.
- **Accessibility (all five modules)** — `aria-hidden="true"` added to every decorative `<i class="fas ...">` icon that was missing it, including icons generated dynamically in JS (`index-audit.js`'s `renderDetailsTable()`). Icon-only action buttons without an accessible name (e.g. the audit-log "View detail" button) got an `aria-label`.

### Fixed

- **Dashboard dark mode** — `text-secondary` on the "access metrics" toggle measured ~2.6:1 against `--dm-bg` in dark mode (WCAG AA needs ≥4.5:1 for body text); changed to `--dm-text-muted` (~5.5:1).
- **Users** — the password-strength guide on `create.php` said "6 characters" while the actual `minlength` validation was 8; corrected. `show.php` rendered a broken `<a href="https://wa.me/">` when a user had no phone number; now shows "Not registered" as plain text.
- **Permissions/Roles/Audit Log** — none of the three controllers passed a 5th `$module_styles` argument to `render()`, so none had a dedicated CSS file to fix mobile touch targets; all three now do (see Added).

## [3.16.0] - 2026-07-23

### Added

- **Shared layout for standalone auth pages** — new `views/layouts/auth.php` consolidates the `<head>`, dark-mode toggle, and script loading previously duplicated across `login.php`, `forgot_password.php`, `reset_password.php`, and `accept_invitation.php`. `App\Core\Controller::renderStandalone($view, $data, $title, $module_scripts)` now mirrors `render()`'s `getView()` pattern and requires the shared layout, so each auth view file contains only its page-specific card markup — no `<html>`, no `ob_start()`/`require` boilerplate.
- **Shared layout for error pages** — new `views/layouts/error.php` replaces three near-identical full-document error views. `403.php`, `404.php`, `500.php` now only set `$code`, `$tone`, `$heading`, `$message` and require the layout. New `public/css/modules/errors/errors.css` / `errors-dark.css` provide light/dark tokens (`--error-*`, reusing `--dm-*` where applicable) instead of hardcoded inline `<style>` colors.
- **Shared password show/hide toggle** — a single delegated click handler in `public/js/core/common-utils.js` (`[data-password-toggle]`) replaces three duplicated implementations in `login.js`, `reset_password.js`, and `accept-invitation.js`. Works on both admin and auth pages without per-module wiring.
- **`<noscript>` and JS-failure fallback for flash messages** — `views/layouts/messages.php` now renders a plain Bootstrap alert inside `<noscript>` for users without JavaScript, and the inline script itself falls back to a plain alert if `ToastUtils`/`AlertUtils` (SweetAlert2) fail to load.

### Changed

- **Auth pages — accessibility** — all form inputs now have a paired `<label class="sr-only">` (previously placeholder-only). The password show/hide affordance is unified as a `<button type="button" data-password-toggle="#field" aria-pressed aria-label>` across all four auth views (was an inaccessible `<span>` on `login.php`, inconsistent `<button>` markup elsewhere).
- **Dark mode toggle — accessibility** — `#theme-toggle` (in both `layouts/header.php` and `layouts/auth.php`) now has `aria-label="Toggle dark mode"` and `aria-pressed` synced to the active theme; previously relied on an unreliable `title` attribute with no accessible name for icon-only content.
- **Motion** — `theme-toggle.js`'s icon-spin animation no longer uses an overshoot/bounce easing curve and now skips entirely under `prefers-reduced-motion`. The login card's `fadeInUp` entrance and the SweetAlert2 toast slide animations also respect `prefers-reduced-motion`.
- **Theming** — `login.css` / `login-dark.css` and the new `errors.css` / `errors-dark.css` replaced hardcoded hex colors with CSS custom properties (`--login-*`, `--error-*`), reusing the existing `--dm-*` dark-mode tokens instead of redeclaring equivalent values.
- **Removed the Google Fonts CDN `<link>`** from the auth layout — the rest of the app already relies on the system-font fallback chain declared by AdminLTE; auth pages now do the same, avoiding an extra external, render-blocking request.
- Touch targets for icon-only buttons (password toggle, theme toggle) are now ≥44×44px on mobile viewports.

### Fixed

- **404 page heading unreadable** — `text-warning` (`#ffc107`) on the error page's light background produced a contrast ratio of ~1.5:1 (WCAG AA requires 3:1 minimum for large text). Replaced with `--error-warning: #a16207`, a darker gold that reads clearly as "warning yellow" and passes at ~4.5:1.
- **Placeholder text unreadable in dark mode on auth pages** — `login-dark.css`'s `::placeholder` color (`#868e96`) measured ~3.0:1 against the dark input background, below the 4.5:1 WCAG AA threshold for text. Now uses `var(--dm-text-muted)` (~5.4:1).
- **Wrong initial icon state on password toggles** — `reset_password.php` and `accept_invitation.php` showed `fa-eye` (visible-state icon) while the field was still hidden; corrected to `fa-eye-slash`, matching `login.php` and the shared toggle handler's expectations.
- **`accept-invitation.js` missing the shared submit-loading pattern** — unlike `login.js`, `forgot_password.js`, and `reset_password.js`, it neither played the card entrance animation nor used `ToastUtils.loadingWithMinTime` on submit. Aligned to the same pattern.
- **`views/errors/500.html` was dead code** — a second, fully divergent implementation of the 500 page that `ErrorHandler` never referenced (only `500.php` is used). Removed.
- **Error page button text unreadable in dark mode** — the "Back to Home" link inherited the global dark-mode anchor color (`--dm-info`, blue) instead of staying white against its own blue button background, due to the shared `html.dark-mode a:not(.btn)...` rule not excluding it. Fixed by adding the `.btn` class so the exclusion applies.
- **Border-radius/border-top visual clash** on the auth card (`.card-outline.card-primary` combined a full 10px `border-radius` with a straight 3px `border-top` accent) — changed to `border-radius: 0 0 10px 10px` so the accent bar runs flush.
- Heading hierarchy on error pages jumped from `<h1>` to `<h3>` with no `<h2>`; corrected, and content is now wrapped in a `<main>` landmark.

## [3.15.3] - 2026-07-13

### Fixed

- **Remember-me cookie not revoked on password reset via token** — `UserPasswordTrait::resetPassword()` (used by `InvitationController::acceptInvitation()` and `PasswordResetController::resetPassword()`) updated the password hash but never called `clearRememberToken()`, unlike `User::updatePassword()`. An attacker's stolen remember-me cookie stayed valid after the account owner accepted an invitation or completed a forgot-password reset. `clearRememberToken($id)` is now called after a successful password update in `resetPassword()`, matching `updatePassword()`.

### Changed

- **README polished for open source** — added PRs-welcome/Conventional-Commits badges, a quick-nav link row, a full Table of Contents, and a Screenshots section (login, dashboard, users, roles).
- **`CONTRIBUTING.md` name fix** — replaced leftover "ProyectoBase" references (title, intro, PHPDoc `@package` examples, closing line) with "PHP MVC Admin Starter" / `PhpMvcAdminStarter`.

---

## [3.15.2] - 2026-06-25

### Security

- **RCE en `ImageService` por MIME type client-controlled** — `processImage()` usaba `$_FILES['type']` (header HTTP enviado por el cliente) para validar el MIME type, permitiendo a cualquier usuario autenticado subir un webshell PHP falsificando el `Content-Type`. Corregido reemplazando la validación con detección server-side via `(new \finfo(FILEINFO_MIME_TYPE))->file($tmp_name)`. Se agregó whitelist de extensiones (`jpg`, `jpeg`, `png`, `gif`, `webp`) para rechazar extensiones no-imagen independientemente del MIME. Se agregó `.htaccess` en `public/uploads/users/` bloqueando ejecución PHP como defensa en profundidad.
- **Stored XSS en mensajes de sesión** — `views/layouts/messages.php` usaba `addslashes()` para escapar `$_SESSION['welcome_user']`, `$_SESSION['message']` e `$_SESSION['icon']` antes de interpolarlos en bloques `<script>`. `addslashes()` no escapa `</script>`, permitiendo que un payload (e.g. nombre de usuario con `</script><script>alert(1)</script>`) rompa el bloque de script. Corregido reemplazando las tres interpolaciones con `json_encode()`, que escapa `</` como `<\/`.

---

## [3.15.1] - 2026-06-05

### Fixed

- **XSS in `$user['image']` src attribute** — `views/users/show.php` and `views/users/update.php` (two locations) echoed the image filename directly into `src="..."` without escaping. Wrapped with `htmlspecialchars()` to prevent attribute-injection attacks.
- **Undefined `$user['position']` in update view** — `views/users/update.php` profile-preview card referenced a `position` column that does not exist in the schema (removed in 3.10.0). Replaced with `$user['role_name'] ?? ''`.
- **Open redirect in CSRF failure handler** — `app/Core/Controller::csrfCheck()` redirected to `$_SERVER['HTTP_REFERER']` without validation, allowing an attacker-controlled `Referer` header to send users to external URLs on CSRF token failure. Redirect now only follows the referrer if it starts with the application's `URL` constant; falls back to `URL` otherwise.
- **Logout unprotected on GET route** — `GET /logout` triggered session destruction with no CSRF token, allowing any third-party page to log users out via `<img src="...">`. Route changed to `POST`; `views/layouts/header.php` logout link replaced with a `<form method="POST">` containing a CSRF token; `AuthController::logout()` now calls `$this->csrfCheck()`.
- **Remember-me cookie not revoked on password change** — `User::updatePassword()` updated the password hash but left `remember_token` intact, meaning an attacker's stolen cookie stayed valid after the account owner changed their password. `clearRememberToken($id)` is now called unconditionally after a successful password update.
- **CSRF token not rotated on password-change error path** — `UserController::updateProfilePasswordAjax()` only called `regenerateCSRFToken()` in the success branch. Token rotation moved before the `if/else` so it always runs, regardless of whether `updatePassword()` succeeds.

### Added

- **Dashboard CSS module** — new `public/css/modules/dashboard/dashboard.css` registered via `DashboardController` as a `module_style`. Contains all dashboard-specific animation and layout rules without touching AdminLTE or Bootstrap classes.
- **Slide+fade animation for access-metrics toggle** — the hidden metrics row now uses CSS `max-height` + `opacity` + `translateY` transitions (`600 ms / 480 ms`, `cubic-bezier(0.4, 0, 0.2, 1)`) instead of jQuery `animate()`. Initial restore from `localStorage` suppresses the transition via `requestAnimationFrame` to avoid animating on page load.
- **Chevron arrow on toggle button** — `fa-eye` replaced with `fa-sliders-h`; a `fa-chevron-down` icon appended after the label text rotates 180° (CSS `transform`) when the metrics row is visible.
- **Chart.js entrance animation** — all three dashboard charts (donut, bar, line) now specify `animation: { duration: 700, easing: 'easeInOutQuart' }` for a smooth render on initial load and on theme change.
- **Staggered entrance animations for stat cards** — the four top `small-box` widgets fade and slide up on page load with 70 ms stagger between each (`@keyframes db-fadein-up`).
- **Staggered entrance for chart cards** — the three chart cards (`dashboard-charts` row) animate in with a combined fade + `translateY` + `scale(0.98→1)` effect at 200 / 310 / 420 ms delays.
- **Hover lift on chart cards** — `translateY(-3px)` + box-shadow on hover with dark-mode–aware shadow intensity.
- **Recent Users card entrance** — `.dashboard-recent` row animates in at 520 ms delay; table rows show a left-border accent (`#007bff` / `#4dabf7` dark) on hover.

---

## [3.15.0] - 2026-06-04

### Added

- **Pending Invitations widget** — new `small-box bg-warning` showing the count of active (not used, not expired) invitation tokens. Sourced from `PasswordReset::getPendingInvitationsCount()`. Cache key `pending_invitations` invalidated in `UserController::save()` (invite branch), `UserController::resendInvitationAjax()`, and `InvitationController::acceptInvitation()`.
- **Password Resets This Week widget** — new `small-box bg-secondary` showing reset tokens created in the last 7 days. Sourced from `PasswordReset::getResetRequestsThisWeek()`. Cache key `resets_this_week` invalidated in `PasswordResetController` after `$this->resets->create($userId, 'reset')`.
- **Toggleable access-metrics row** — second widget row (Pending Invitations + Resets This Week) hidden by default; a link above it shows/hides it with a jQuery fade animation (300 ms). Preference persisted in `localStorage` under `dashboard_access_metrics_visible`. Visible only for users with the `users` permission.
- **4 new integration tests** in `PasswordResetTest`: `getPendingInvitationsCount` (active tokens counted, used tokens excluded) and `getResetRequestsThisWeek` (recent tokens counted, returns int).
- **2 new integration tests** in `UserStatsTest`: `getStatistics` and `getUsersByStatus` include `pending` key.

### Fixed

- **Donut chart ignored STATUS_PENDING** — `UserStatsTrait::getUsersByStatus()` and `getStatistics()` previously omitted `status = 2` users. Both methods now include a `pending` key with `SUM(CASE WHEN status = 2 THEN 1 ELSE 0 END)`. The donut chart renders three segments: Active (green `#28a745`), Inactive (red `#dc3545`), Pending (yellow `#ffc107`).
- **Recent Users table missing Pending badge** — status badge in `views/dashboard/index.php` was a 2-case `if/else`; extended to `if/elseif/else` for status 0/1/2 with a `badge-warning` "Pending" label.

### Changed

- **`DashboardController`** — imports `PasswordReset`; loads `pending_invitations` and `resets_this_week` via `DashboardCache::remember()`; passes both to the view.
- **`DashboardCache` invalidation contract** updated in `CLAUDE.md` to document the two new cache keys and their invalidation controllers.
- **Test suite** — 281 tests, 498 assertions (up from 275 / 486 in 3.14.0).

---

## [3.14.0] - 2026-05-27

### Added

- **User invitation by email** — admin creates a user with status=pending; the system sends a 48 h invitation link; the user sets their own password via a standalone accept-invitation page; the account activates automatically on acceptance:
    - `users.status` now has three values: `0` inactive, `1` active, `2` pending (new). `User::STATUS_PENDING` constant added.
    - **`InvitationController`** — two public (no-auth) actions: `showAcceptForm()` validates the token and renders `views/auth/accept_invitation.php`; `acceptInvitation()` sets the password, activates the user, marks the token used, and logs `invitation_accepted`.
    - **`MailService::sendInvitationEmail(string $email, string $token, string $inviterName): bool`** — invitation email via PHPMailer with a 48 h expiry message and `/accept-invitation?token=` link.
    - **`UserController::save()`** — invite branch (POST `invite=1`) stores an unusable pre-hashed placeholder password, sets `STATUS_PENDING`, creates a `PasswordReset` token of type `invitation`, sends the email, and logs `invite`.
    - **`UserController::resendInvitationAjax(int $id)`** — AJAX endpoint; rejects non-pending users; invalidates the previous token, issues a new 48 h token, resends the email, logs `invite_resent`.
    - **`views/auth/accept_invitation.php`** — standalone auth page (anti-FOUC IIFE, dark-mode.css, login-dark.css, theme-toggle.js); password + confirm-password fields with eye-toggle; `card-outline card-success`.
    - **`public/js/modules/auth/accept-invitation.js`** — jQuery Validate rules for password (min 8) and confirm_password (`equalTo`); eye-toggle handlers; loading toast on submit.
    - **Invitation toggle on create-user form** — `custom-switch` hides password fields and sets `invite=1`; jQuery Validate password rule becomes conditional on `$('#invite').val() !== '1'`; status badge updates in real time.
    - **"Pending" badge** — 3-way status badge (Pending/warning, Active/success, Inactive/danger) in `views/users/index.php` and `views/users/show.php`.
    - **"Resend Invitation" button** — in `views/users/index.php` (DataTables row, pending only) and `views/users/show.php` (pending only); AJAX handlers in `index-users.js` and `show-user.js` with `AlertUtils.confirm` → `ToastUtils.loadingWithMinTime` → `location.reload()`.
    - **3 new routes** in `routes/web.php`: `GET /accept-invitation` (guest middleware), `POST /accept-invitation` (no middleware), `POST /users/{id}/resend-invitation` (`auth + perm:users`).
    - **20 integration tests** across 4 new test classes: `PendingUserBlockTest` (5), `InvitationCreateTest` (6), `AcceptInvitationTest` (6), `ResendInvitationTest` (3).

- **Password reset refactored to dedicated table** — tokens moved out of `users` into a dedicated `password_resets` table:
    - **`password_resets` table** — `id`, `user_id FK`, `token CHAR(64)`, `type ENUM('reset','invitation')`, `expires_at DATETIME`, `used_at DATETIME NULL`, `created_at`. Supports multiple concurrent tokens per user.
    - **`App\Models\PasswordReset`** — `create(int $userId, string $type, int $ttlSeconds): array` (generates raw token + SHA-256 hash, inserts row, returns `[token, record]`); `findValidByToken(string $rawToken, string $type): ?array` (SHA-256 hash lookup, expiry + used_at check); `markUsed(int $id): bool`; `invalidatePreviousByType(int $userId, string $type): void`; TTL constants `TTL_RESET = 3600`, `TTL_INVITATION = 172800`.
    - **`PasswordResetController`** updated to use `PasswordReset::create()` and `PasswordReset::findValidByToken()` instead of `users.reset_token` columns.
    - **Legacy `users` columns removed** — `reset_token`, `reset_token_expires`, `reset_token_used` dropped from `schema.sql` and from `User` model / `UserPasswordTrait`.
    - **`minimal_seed.sql`** updated with `TRUNCATE TABLE password_resets`.
    - **5 integration tests** in `PasswordResetTest` + updated `PasswordResetFlowTest` and `PendingUserBlockTest`.

### Changed

- **`AuthController::login()`** — blocks `STATUS_PENDING` users before the `STATUS_INACTIVE` check; both return the same generic warning message to avoid status enumeration.
- **`User::validateData()`** — password validation skipped when `status === STATUS_PENDING` (invitation path sets an unusable placeholder); length check also bypassed for pending creates.
- **`views/users/index.php`** — pending users show a "Resend" action button instead of the toggle-status button.
- **`docs/TESTING.md`**, **`docs/ACCESS_CONTROL.md`**, **`docs/SEEDING.md`**, **`CLAUDE.md`** — updated to reflect the new invitation flow, `password_resets` table, user status values, and extended test suite.

---

## [3.13.1] - 2026-05-26

### Fixed

- **Role required on user create/edit** — the role field now carries `required` validation both client-side (jQuery Validate) and server-side (`User::validateData()`); the placeholder changed from "No role assigned" to "Select a role".
- **jQuery Validate added to permissions modal** — `modal-permission.js` rewritten with jQuery Validate rules (`required`, `maxlength: 60`, `remote` uniqueness check against `/permissions/check-name`), `isSubmitting` guard, and proper reset on modal close. Consistent with the existing validation in the roles modal.
- **`/permissions/check-name` route** — new `POST` endpoint (`Permission@checkName`) added to `routes/web.php`; gated by `auth` middleware.
- **Thin controllers** — extracted validation logic that lived inline in controllers into model methods:
    - `User::validatePasswordChange()` and `User::validateNewPassword()` centralise password validation; called by `ProfileController`, `UserController`, and `PasswordResetController`.
    - `Permission::getUsersWithoutFormatted()` centralises Select2 formatting; `PermissionController::getUsersWithout()` delegates to it.
    - `Role::syncPermissions()` now internally invalidates permission timestamps for all role users after commit; `RoleController` no longer needs to do it manually.

### Changed

- **`app/Core/Model.php`** — base class now provides fully usable generic CRUD (`find`, `all`, `insert`, `update`, `delete`, `query`, `getLastInsertId`, `trimInput`). All concrete models extend and inherit these; model-specific methods override only where JOINs or custom field handling are needed.
- **`$tabla` → `$table`** — renamed in `User`, `Role`, and `Permission` to match the protected `$table` property declared in the base `Model`. Visibility changed from `private` to `protected` so the base class can reference it.
- **`getLastInsertId()` deduplicated** — removed from `User`, `Role`, and `Permission`; the method now lives only in the base `Model`.
- **`User.php` split into traits** — the 1 270-line model reorganised into three focused traits under `app/Models/Traits/`:
    - `UserAuthTrait` — login queries (`loginByEmail`, `loginByDocumentNumber`), lookup methods (`findByEmail`, `findByDocumentNumber`), uniqueness checks (`emailExists`, `documentTypeExists`, …), and login throttle (`recordFailure`, `clearAttempts`, `unlock`, `getLockStatus`).
    - `UserPasswordTrait` — password reset token lifecycle (`createPasswordResetToken`, `setResetToken`, `getUserByResetToken`, `resetPassword`), remember-me token (`setRememberToken`, `findByRememberToken`, `clearRememberToken`), and `verifyCurrentPassword`.
    - `UserStatsTrait` — dashboard aggregation queries (`getStatistics`, `getRecent`, `getUsersByStatus`, `getUsersByMonth`).
- **`User.php` `forgetUserCaches()`** — dashboard cache invalidation extracted to a private helper called by `create`, `update`, and `updateStatus`, eliminating four repeated `DashboardCache::forget()` calls.

---

## [3.13.0] - 2026-05-26

### Added

- **Dark mode** — system-aware theme toggle with `localStorage` persistence and zero-DB-query design:
    - **Anti-FOUC inline script** in `views/layouts/header.php` (`<head>`, before all CSS) — synchronous IIFE reads `localStorage('theme')` and falls back to `prefers-color-scheme`; adds `dark-mode` to `<html>` before the browser paints any pixel.
    - **`public/css/core/dark-mode.css`** — global dark-mode overrides loaded on every page. Covers: CSS custom-property palette (`--dm-bg`, `--dm-bg-alt`, `--dm-border`, `--dm-text`, `--dm-text-muted`, `--dm-primary/success/info/warning/danger`), sidebar light→dark (CSS-only, no HTML class change), navbar, small-box dashboard cards, Bootstrap semantic colors (btn, badge, links, pagination), DataTables (header, rows, hover, pagination), Select2 (dropdown, options, multi-choice tags), SweetAlert2 popup, and webkit autofill fix (`-webkit-box-shadow` inset trick to suppress the yellow background).
    - **`public/js/modules/profile/theme-toggle.js`** — loaded globally from `footer.php`; handles click toggle (writes `localStorage`), syncs icon (moon ↔ sun), animates the icon with a 360° spin + bounce via `cubic-bezier(0.34, 1.56, 0.64, 1)`, and reacts to OS theme changes in real time (only when no manual preference is set). Loaded after `sweetalert-utils.js`, before `$module_scripts`.
    - **Toggle button** in `views/layouts/header.php` navbar (`#theme-toggle`, `navbar-nav ml-auto`, before fullscreen widget).
    - **Global CSS transition** on `*, *::before, *::after` for smooth `background-color`, `color`, `border-color`, and `box-shadow` interpolation when switching themes.
    - **Auth standalone pages** (`views/auth/login.php`, `forgot_password.php`, `reset_password.php`) — each gets the anti-FOUC IIFE, `dark-mode.css`, `login-dark.css`, a fixed `#theme-toggle` button (`.auth-theme-toggle`, bottom-right to avoid SweetAlert2 toast overlap), and `theme-toggle.js`.
    - **`public/css/modules/login/login-dark.css`** — auth-specific dark overrides: page background gradient, card + card-header, login-card-body, inputs + placeholder + focus ring, input-group icons, iCheck label, links, footer text, and the `.auth-theme-toggle` button (bottom-right, hover opacity).

### Changed

- **`views/layouts/header.php`** — added anti-FOUC script (first element in `<head>`), `dark-mode.css` link (after `ui-components.css`), and `#theme-toggle` nav item.
- **`views/layouts/footer.php`** — added global load of `theme-toggle.js` after `sweetalert-utils.js`.

---

## [3.12.0] - 2026-05-25

### Added

- **Audit Log module** — read-only activity log for all admin actions:
    - `activity_logs` table in `schema.sql`: `id`, `actor_id` (nullable FK → `users`), `actor_label` (snapshot of user display name at event time), `module`, `action`, `description`, `details` (JSON), `ip_address`, `user_agent`, `created_at`.
    - **`App\Services\AuditLogger`** — static service with a single `log(array $data)` method. Reads `actor_id` and `actor_label` from session, resolves client IP from `$_SERVER`, and delegates to `ActivityLog::create()`. Silently ignores write failures. Also calls `DashboardCache::forget('audit_today')` after every successful insert to keep the dashboard count current.
    - **`ActivityLog` model** — append-only: `create()`, `getAll(array $filters)`, `getDistinctModules()`, `getDistinctActions()`, `getActorsWithLogs()`, `countToday()`, `purgeOlderThan(int $days)`.
    - **`AuditLogController`** — read-only index with server-side filter support (module, action, actor, date range).
    - **View `views/audit-log/index.php`** — filter card (collapsed by default) + DataTables table with export buttons; date inputs with calendar icon trigger native picker on mobile.
    - **Partial `views/audit-log/_modal-detail.php`** — event detail modal with dynamic header subtitle (module badge + action code), meta grid, description callout, and human-readable key/value details table (no raw JSON).
    - **`public/js/modules/audit-log/index-audit.js`** — DataTables init, `humanizeKey()` / `renderDetailsTable()` helpers, responsive fix for DataTables child rows (mobile `TypeError` guard).
    - **Route** `GET /audit-log` (middleware: `auth + perm:audit_log`).
    - **Permission `audit_log`** — seeded in `database/seeder.sql`; granted to Administrator via `is_system = 1` (`*`).
    - **Sidebar link** gated by `audit_log` under the Administration section.
    - **Dashboard "Events Today" card** — `DashboardCache::remember('audit_today', ...)` in `DashboardController`; `small-box bg-secondary` visible only when `canViewAuditLog`.
    - **Seeder audit entries** — 17 `activity_logs` rows in `database/seeder.sql` reflecting the full setup timeline (roles, permissions, users, sync, first login).
    - **Instrumentation** — `AuditLogger::log()` called in `AuthController` (login/logout), `UserController` (create/update/delete/status/unlock), `PermissionController` (create/update/delete/assign/revoke), `RoleController` (create/update/delete/sync).

### Changed

- **`DashboardController`** — imports `ActivityLog`, loads `audit_today` via `DashboardCache`, passes `auditToday` and `canViewAuditLog` to the view.
- **`views/dashboard/index.php`** — new `small-box bg-secondary` card (Events Today) rendered after the Roles card, visible only when the user has `audit_log`.

---

## [3.11.0] - 2026-05-24

### Added

- **Brute-force login throttling** — lockout after N consecutive failed login attempts with automatic lazy unlock by time and manual admin unlock:
    - 3 new columns on `users` table: `login_attempts INT NOT NULL DEFAULT 0`, `locked_until DATETIME NULL`, `last_attempt_at DATETIME NULL`.
    - 2 new `.env` variables: `LOGIN_MAX_ATTEMPTS` (default 5) and `LOGIN_LOCKOUT_MINUTES` (default 15).
    - **`User` model** — 4 new throttle methods: `recordFailure(int $userId)` (single UPDATE that increments counter and sets `locked_until` on threshold), `clearAttempts(int $userId)` (reset after successful login), `unlock(int $userId)` (admin manual unlock, returns bool), `getLockStatus(int $userId)` (lazy evaluation of `locked_until` vs `NOW()`, no write).
    - **`User` model** — 2 new lookup methods: `findByEmail(string $email)` and `findByDocumentNumber(string $documentNumber)` — resolve the user row without verifying the password, enabling the throttle check before `password_verify`.
    - **`App\Services\LoginThrottleService`** — orchestration layer: `isLocked(array $user)` (returns `locked`, `remaining_seconds`, `message`), `registerFailure`, `clearOnSuccess`, `unlock`, `formatRemaining(int $seconds)` (human-readable string, singular/plural).
    - **`AuthController::login()`** refactored into 5 explicit steps: resolve user → throttle check → `password_verify` → status check → session init + clear attempts. Locked requests never reach `password_verify` (no timing leak). Email/document lookup failures are silent (do not reveal user existence).
    - **Admin manual unlock** — `POST /users/{id}/unlock-login` route (middleware `auth + perm:users`), `UserController::unlockLoginAjax()` endpoint (CSRF + `jsonResponse`), locked badge in `views/users/show.php` (conditionally shown when `locked_until > NOW()`), and AJAX handler in `show-user.js` (`AlertUtils.confirm` → `ToastUtils.loadingWithMinTime` → `location.reload()`).
- **19 integration tests** in `tests/Integration/Auth/LoginThrottleTest.php` — covers `recordFailure` (counter, `last_attempt_at`, `locked_until` threshold), `getLockStatus` (active, expired, fresh), `clearAttempts`, `unlock`, `LoginThrottleService::isLocked` (locked/unlocked/expired), and `formatRemaining` (minutes+seconds, singular, zero).

### Changed

- **`AuthController`** — uses `LoginThrottleService` injected in constructor; login flow split into `findByEmail`/`findByDocumentNumber` (resolve) + `password_verify` (verify) instead of the previous single `loginByEmail`/`loginByDocumentNumber` call.
- **`UserController`** — injects `LoginThrottleService` for the unlock endpoint.

---

## [3.10.0] - 2026-05-21

### Added

- **`role_permissions` pivot table** — `(id, role_id FK, permission_id FK, UNIQUE(role_id, permission_id))` in `schema.sql`; `ON DELETE CASCADE` on both FK. Enables role-level permission inheritance without replacing per-user assignments.
- **`roles.is_system` column** — `tinyint(1) NOT NULL DEFAULT 0`. Roles with `is_system = 1` (Administrator) cannot be deactivated or deleted via the UI; `Auth::isAdmin()` now derives from this flag instead of the role name.
- **Role↔permission assignment UI** — `GET /roles/{id}` detail page (`views/roles/detail.php`) with a checkbox list of all active permissions; `POST /roles/sync-permissions` AJAX endpoint (`RoleController::syncPermissions`) with CSRF, server-side validation, and cache invalidation for all users of that role.
- **`Role` model methods** — `getAssignedPermissionIds(int $roleId)`, `getPermissionNames(int $roleId)` (active only), `syncPermissions(int $roleId, array $permissionIds)` (DELETE+INSERT transaction), `getUserIdsByRole(int $roleId)`.
- **Permission UNION in `Auth`** — `Auth::resolvePermNames()` private helper merges direct `user_permissions` + role `role_permissions` via `array_unique(array_merge(...))`. Used in `Auth::login()`, `Auth::attemptRememberLogin()`, and `Auth::refreshPermissionsIfStale()`. Returns `[]` (no DB query) when `role_id` is `null`.
- **`role_id` in user forms** — `UserController::create()` and `edit()` inject `$activeRoles`; `prepareUserData()` maps `role_id` with `PDO::PARAM_NULL` when empty. `views/users/create.php` and `views/users/update.php` include a Select2 role selector.
- **Role column in user list** — `User::getAll()` includes `LEFT JOIN roles r ON u.role_id = r.id` and exposes `r.name AS role_name`; `views/users/index.php` shows the Role column (N/A for users without a role).
- **Dashboard "Total Roles" card** — `DashboardController` loads `role_stats` via `DashboardCache::remember('role_stats', ...)` and passes `canManageRoles`; the fourth stat card (bg-info) shows total roles with a "Manage" link for users with `roles`.
- **`public/js/modules/roles/detail-role.js`** — checkbox sync handler with `ToastUtils.loadingWithMinTime` and CSRF rotation.
- **Integration tests** — `RolePermissionTest` (11 cases: sync, idempotency, inactive-permission filtering, getUserIdsByRole); `AuthIntegrationTest` extended with 3 UNION cases (merge, dedup, empty); `UserTest` extended with 4 cases (create/update with role_id, NULL role_id, getAll JOIN).

### Changed

- **`Auth::isAdmin()`** — now reads `$_SESSION['user_is_admin']` (bool, set from `roles.is_system` at login) instead of comparing `$_SESSION['user_position']` to `'administrator'`. The role name can be changed freely without breaking admin detection.
- **`Auth::login()`** — sets `$_SESSION['user_is_admin']` and `$_SESSION['user_role']` (role display name) from the JOIN result; removes `$_SESSION['user_position']`.
- **`Auth::logout()`** — removed the `int $userId` parameter; reads `$_SESSION['user_id']` internally to avoid a zero-ID query when the session is empty.
- **`Auth::checkTimeout()`** — fail-closed: a session without `last_access` is destroyed and returns `false` immediately.
- **`Auth::checkSecurity()`** — fail-closed: a session without `ip` or `user_agent` is destroyed and returns `false` immediately.
- **`AuthMiddleware`** — calls `Auth::refreshPermissionsIfStale()` after a successful `attemptRememberLogin()` before returning.
- **`AuthController`** login query includes `LEFT JOIN roles r ON u.role_id = r.id` to supply `role_name` and `role_is_system`.
- **`Role` mutations** (`create`, `update`, `updateStatus`, `syncPermissions`) all call `DashboardCache::forget('role_stats')`.
- **`tests/fixtures/sql/minimal_seed.sql`** — roles inserted before users to satisfy the FK constraint (required for MySQL 8.0 in CI); added `role_permissions` seed row (Editor → `users`).
- **`docs/ACCESS_CONTROL.md`**, **`docs/SEEDING.md`**, **`docs/TESTING.md`**, **`CLAUDE.md`**, **`README.md`**, **`PROMPTS.md`**, **`CONTRIBUTING.md`** — updated to reflect the two-level permission model, new session keys, system roles, and the extended test suite.

### Removed

- **`users.position` column** — the "position" field mixed display cargo with the admin flag. Both concerns are now covered by `roles.name` (display) and `roles.is_system` (admin detection). `$_SESSION['user_position']` removed from all session writes and reads.

---

## [3.9.0] - 2026-05-20

### Added

- **`roles` table** — `id`, `name` (varchar 60, unique), `description` (varchar 255 nullable), `status` (tinyint default 1), timestamps. Created before `users` in `schema.sql` to satisfy the FK constraint.
- **`role_id` FK on `users`** — `INT DEFAULT NULL` column + `CONSTRAINT fk_users_role FOREIGN KEY (role_id) REFERENCES roles(id)` in `schema.sql`.
- **`roles.manage` permission** — inserted in `database/seeder.sql` and granted to admin in the permission matrix.
- **`App\Models\Role`** — `getAllWithUserCount()`, `getById()`, `getAllActive()`, `getStatistics()`, `nameExists()`, `create()`, `update()`, `updateStatus()`, `countUsers()`, `getLastInsertId()`. All mutation methods call `DashboardCache::forget('user_stats')` and `DashboardCache::forget('users_by_status')`.
- **`App\Controllers\Roles\RoleController`** — `pageIndex()`, `create()`, `update()`, `toggleStatus()`, `checkName()`. CRUD via AJAX + shared modal, logical delete only (no physical DELETE).
- **5 routes** in `routes/web.php`: `GET /roles`, `POST /roles/create`, `POST /roles/update`, `POST /roles/toggle-status`, `POST /roles/check-name`. All gated by `auth + perm:roles.manage` (check-name uses `auth` only, matching the `check-email` pattern).
- **`views/roles/index.php`** — info-boxes (Total/Active/Inactive), DataTables list with ID, Name, Description, Users, Status, Actions columns; Edit and Toggle-status buttons per row.
- **`views/roles/_modal_role.php`** — shared create/edit modal. Status field intentionally omitted — status is managed exclusively via the toggle button in the table.
- **`public/js/modules/roles/index-roles.js`** — DataTables init, open-modal-in-create-mode handler, toggle-status handler with client-side guard (blocks deactivation when users are assigned).
- **`public/js/modules/roles/modal-role.js`** — jQuery Validate (name required + maxlength 60 + remote uniqueness check, description maxlength 255), `isSubmitting` guard, open-in-edit-mode handler, AJAX submit, reset on modal close.
- **Sidebar entry** for Roles in `views/layouts/header.php`, gated by `Auth::hasPermission('roles.manage')`. Administration block guard updated to show when `roles.manage` is present.
- **`tests/Integration/Models/RoleTest.php`** — 19 integration tests covering all `Role` model methods. Status assertions use `(int)` cast to handle native PHP types from PDO with `ATTR_EMULATE_PREPARES => false`.
- **`tests/fixtures/sql/minimal_seed.sql`** — added `TRUNCATE TABLE roles`, `ALTER TABLE users ADD COLUMN IF NOT EXISTS role_id INT DEFAULT NULL`, and two seed roles (Editor active, Auditor inactive).

### Changed

- **`docs/SEEDING.md`** — added `roles.manage` column to the permission matrix (admin ✅, others ❌).
- **`CLAUDE.md`**, **`README.md`** — version bumped to 3.9.0; Controllers/ architecture updated to include `Roles/`; Features list and integration suite description updated.

### Fixed

- **`tests/fixtures/sql/minimal_seed.sql`** — removed `ALTER TABLE users ADD COLUMN IF NOT EXISTS role_id` (MariaDB-only syntax, incompatible with MySQL 8.0 used in CI). The column is already present in `schema.sql`, making the `ALTER` redundant.

---

## [3.8.0] - 2026-05-19

### Added

- **Dashboard metrics** — three Chart.js visualizations on the dashboard:
    - Donut chart: active vs inactive users
    - Bar chart: top 5 permissions by assigned users
    - Line chart: user registrations over the last 6 months
- **`App\Services\DashboardCache`** — session-based cache for dashboard metrics with configurable TTL (`DASHBOARD_CACHE_TTL` in `.env`, default 300 s) and event-driven invalidation. API: `get`, `put`, `remember`, `forget`, `flush`.
- **`User::getUsersByStatus()`** — returns active/inactive counts for the donut chart.
- **`User::getUsersByMonth(int $months)`** — returns registration counts per month, zero-filled for empty months.
- **`Permission::getTopAssigned(int $limit)`** — returns top N active permissions by assigned user count.
- **`DASHBOARD_CACHE_TTL`** environment variable in `.env.example`.
- **11 unit tests** for `DashboardCache` (`tests/Unit/Services/DashboardCacheTest.php`).
- **13 integration tests** for the new model methods (`UserDashboardTest`, `PermissionDashboardTest`).
- **8 integration tests** for cache invalidation (`DashboardCacheInvalidationTest`) — verifies that model mutations clear the correct cache keys.

### Changed

- **`DashboardController::index()`** — all data fetched via `DashboardCache::remember()`; passes `usersByStatus`, `topPerms`, and `usersByMonth` to the view; loads `chart` plugin and `dashboard/index-dashboard` module script.
- **`User::create()`, `update()`, `updateStatus()`** — call `DashboardCache::forget()` on the user-related keys after a successful write.
- **`Permission::create()`, `update()`, `updateStatus()`** — call `DashboardCache::forget()` on the permission-related keys after a successful write.
- **`PermissionController::assignUser()`, `revokeUser()`** — call `DashboardCache::forget()` on `perm_stats` and `top_permissions` after a successful operation.
- **`views/dashboard/index.php`** — added three chart cards; data passed to JS via `data-*` attributes on canvas elements (no `<script>` blocks in views).
- **`docs/TESTING.md`** — updated unit and integration suite tables with the 3 new test classes.
- **`docs/AJAX_AND_MODULES.md`** — added "Passing PHP data to JS (non-AJAX)" section documenting the `data-*` attribute pattern.
- **`CLAUDE.md`**, **`PROMPTS.md`** — added `DashboardCache` section, updated module list and version references.
- **`README.md`**, **`CONTRIBUTING.md`** — updated features, config example, and architecture references to include `DashboardCache`.

---

## [3.7.0] - 2026-05-16

### Added

- **`public/js/core/sweetalert-utils.js`** — centralised SweetAlert2 utility layer:
    - `ToastUtils`: `success`, `error`, `warning`, `info`, `loading`, `loadingWithMinTime(message, action, minMs)` — guarantees a minimum display time before running the async action, eliminating the flash-of-loading pattern
    - `AlertUtils`: `confirm(title, text, onConfirm, options)` (supports `options.html` for rich body text), `confirmDelete`, `welcome(name)` (animated login popup), `image(src, alt, confirmButtonText)` (lightbox viewer)

### Changed

- **`views/layouts/footer.php`** — loads `sweetalert-utils.js` globally after `ui-components.js`; all module scripts now have `ToastUtils` and `AlertUtils` available without extra imports
- **`views/layouts/messages.php`** — rewritten to use `ToastUtils[icon](message)` for flash messages and `AlertUtils.welcome(name)` for `$_SESSION['welcome_user']`; removed nested `if` structure
- **`app/Controllers/Auth/AuthController.php`** — login success now sets `$_SESSION['welcome_user']` instead of `$_SESSION['message']` + `$_SESSION['icon']`, triggering the dedicated welcome popup
- **All JS modules** — removed every inline `Swal.fire()` call; `ToastUtils.loadingWithMinTime()` replaces bare `Swal.showLoading()` + `setTimeout` patterns; `AlertUtils.confirm()` replaces inline confirm dialogs:
    - `public/js/modules/auth/login.js`, `forgot_password.js`, `reset_password.js` — submit handlers use `loadingWithMinTime` with descriptive messages
    - `public/js/modules/users/create-user.js`, `update-user.js` — form submit uses `loadingWithMinTime`
    - `public/js/modules/users/index-users.js` — toggle status uses `AlertUtils.confirm` + `loadingWithMinTime`
    - `public/js/modules/users/profile-user.js` — password change and profile update use `loadingWithMinTime`; password change success shows `ToastUtils.success` before redirecting to logout
    - `public/js/modules/users/show-user.js` — profile image lightbox uses `AlertUtils.image`
    - `public/js/modules/permissions/index-permissions.js` — toggle status uses `AlertUtils.confirm` + `loadingWithMinTime`
    - `public/js/modules/permissions/modal-permission.js` — modal closed before `loadingWithMinTime` (modal-first pattern to avoid z-index conflicts)
    - `public/js/modules/permissions/detail-permission.js` — assign and revoke use modal-first pattern + `loadingWithMinTime`; revoke confirm uses `options.html` for rich body text
- **`views/auth/login.php`**, **`forgot_password.php`**, **`reset_password.php`** — include `sweetalert-utils.js` manually (auth views do not use `footer.php`)
- **`views/users/index.php`** — corrected Spanish tooltips (`"Ver usuario"` → `"View user"`, `"Editar usuario"` → `"Edit user"`)
- **`views/permissions/detail.php`** — reordered action buttons (Edit before Back)
- **`docs/AJAX_AND_MODULES.md`** — added SweetAlert2 utilities section documenting `ToastUtils`, `AlertUtils`, `loadingWithMinTime` pattern, and modal-first pattern; updated flash message section with `$_SESSION['welcome_user']`; updated load order to include `sweetalert-utils.js`
- **`CLAUDE.md`**, **`PROMPTS.md`** — updated conventions and prompt templates to reflect `ToastUtils`/`AlertUtils` as the required SweetAlert2 interface

### Removed

- All direct `Swal.fire()` calls from module scripts — `sweetalert-utils.js` is the single declaration point for all SweetAlert2 behavior
- `console.error` and `console.log` calls from all JS modules
- `docs/SWEETALERT_MIGRATION.md` — temporary migration plan, no longer needed

---

## [3.6.0] - 2026-05-13

### Added

- **PHPUnit 11 test suite** — two independent suites with 115 tests and 158 assertions:
    - `Unit` suite (`tests/Unit/`) — covers `App\Core\Auth`, `App\Core\Router`, `app/Core/helpers.php`, and `App\Services\ImageService`. No DB required; runs in < 2 s.
    - `Integration` suite (`tests/Integration/`) — covers `App\Models\User`, `App\Models\Permission`, and cross-model `Auth` flows (`refreshPermissionsIfStale`, `attemptRememberLogin`). Uses a dedicated test DB with per-test transaction rollback for isolation.
- `tests/bootstrap.php` — loads Composer autoloader, defines `BASE_PATH`/`APP_PATH` constants, and buffers output to prevent "headers already sent" noise in CLI.
- `tests/TestCase.php` — base class for all suites: resets `$_SESSION`, `$_POST`, `$_GET`, `$_COOKIE`, and snapshots/restores `$_SERVER` around each test.
- `tests/IntegrationTestCase.php` — loads `.env.testing` via phpdotenv, resets the `Connection` singleton via reflection, runs schema + seed once per suite, and wraps each test in a `beginTransaction` / `rollBack` cycle.
- `tests/fixtures/images/` — 50×50 JPEG, 80×40 PNG (with alpha), and a corrupt `.txt` for `ImageService` tests.
- `tests/fixtures/sql/minimal_seed.sql` — minimal dataset (1 admin, 1 editor, 2 permissions, 1 assignment) for fast integration test runs.
- `.env.testing.example` — template for local test DB configuration.
- **GitHub Actions workflow** (`.github/workflows/tests.yml`) — two jobs on every push/PR:
    - `unit` — installs PHP 8.2 + extensions, runs `phpunit --testsuite=Unit` (no DB).
    - `integration` — spins up a MySQL 8.0 service container, loads the schema, generates `.env.testing` at runtime, and runs `phpunit --testsuite=Integration`.

### Changed

- `composer.json` — added `phpunit/phpunit ^11.0` to `require-dev`, `Tests\\` PSR-4 mapping to `autoload-dev`, and `test`, `test:unit`, `test:integration` scripts.
- `.gitignore` — added `/.phpunit.cache/`, `/.phpunit.result.cache`, `/tests/coverage/`, `/.env.testing`; added `!tests/fixtures/sql/minimal_seed.sql` exception to the `*.sql` exclusion rule.

---

## [3.5.0] - 2026-05-12

### Changed

- All `app/` subdirectories renamed to PascalCase (`config/` → `Config/`, `controllers/` → `Controllers/`, `core/` → `Core/`, `middleware/` → `Middleware/`, `models/` → `Models/`, `services/` → `Services/`) to align with PSR-4 standard.
- `composer.json` — `autoload.psr-4` mapping `"App\\": "app/"` now resolves all `App\*` classes natively; `autoload.files` path updated to `app/Core/helpers.php`.
- `app/Config/config.php` — removed `require_once autoload.php`; Composer handles all autoloading.
- `public/index.php` — removed hardcoded `require_once app/Core/Router.php`; resolved via Composer PSR-4.
- `README.md`, `CLAUDE.md`, `CONTRIBUTING.md`, `PROMPTS.md` — directory references updated to PascalCase.

### Removed

- `app/Config/autoload.php` — custom `spl_autoload_register` implementation fully replaced by Composer native PSR-4.

---

## [3.4.0] - 2026-05-12

### Added

- **Composer** introduced as dependency manager. `vendor/autoload.php` coexists with the custom PSR-4 autoloader — Composer handles third-party packages, the custom autoloader handles `App\*` classes.
- **`phpmailer/phpmailer` v6.12** — replaces the manually vendored `libs/PHPMailer-master/`.
- **`vlucas/phpdotenv` v5.6** — replaces the hand-rolled `app/config/env.php` parser. `env()` helper moved to `app/core/helpers.php` with identical type-casting semantics.
- **`tecnickcom/tcpdf` v6.11** — replaces the manually vendored `libs/TCPDF-main/`.

### Changed

- `app/config/config.php` — loads `vendor/autoload.php` (conditional) before the custom autoloader; bootstraps phpdotenv via `Dotenv::createImmutable()->safeLoad()`.
- `app/core/helpers.php` — `env()` global helper added; CSRF functions unchanged.
- `app/services/MailService.php` — removed three `require_once` lines pointing to `libs/PHPMailer-master/src/`; resolved via Composer autoloader.
- `public/index.php` — removed redundant `require_once helpers.php` (now loaded inside `config.php`).
- `README.md` — `composer install` added as step 2 of the installation guide.

### Removed

- `libs/PHPMailer-master/` — replaced by `phpmailer/phpmailer` Composer package.
- `libs/TCPDF-main/` — replaced by `tecnickcom/tcpdf` Composer package.
- `libs/` directory — fully removed; no vendored libraries remain.
- `app/config/env.php` — replaced by `vlucas/phpdotenv` + `env()` wrapper in `helpers.php`.

---

## [3.3.0] - 2026-05-11

### Added

- **`App\Core\Auth`** — static hub that centralises all authentication, session, remember-me, and permission-cache concerns. Replaces `AuthorizationService` and `RememberMeService` as the single source of truth for auth state.
    - Session state: `check()`, `id()`, `user()`, `isAdmin()`, `hasPermission()`, `permissions()`
    - Login / logout lifecycle: `login()`, `logout()`
    - Session validation: `checkTimeout()`, `checkSecurity()`
    - Permission cache: `refreshPermissionsIfStale()`
    - Remember-me: `issueRememberCookie()`, `attemptRememberLogin()`, `clearRememberCookie()`

- **`App\Core\ErrorHandler`** — handles 403, 404, and 500 responses; auto-detects AJAX via `X-Requested-With` and returns JSON or the HTML error view.

- **`Permission::assign(int $userId, int $permissionId)`** and **`Permission::revoke()`** — idempotent single-row operations on `user_permissions`; replace the equivalent methods that were in `AuthorizationService`.

- **`User::createPasswordResetToken(string $email)`** — generates token + expiry and delegates to `setResetToken()`; returns the raw token or `null`.

### Changed

- `AuthMiddleware`, `GuestMiddleware`, `PermissionMiddleware` — all calls to old helper functions and `AuthorizationService` replaced with `Auth::` static methods.
- `AuthController` — `initSession()` private method removed; replaced with `Auth::login()`. `logout()` now delegates entirely to `Auth::logout()`. Remember-me cookie issued via `Auth::issueRememberCookie()`.
- `PasswordResetController` — uses `User::createPasswordResetToken()` instead of inline token generation.
- `ProfileController` — now extends `App\Core\Controller`; removed `global $URL` and bare `$_SESSION` auth checks; uses `Auth::check()` / `Auth::id()`.
- `DashboardController` — permission checks use `Auth::hasPermission()` instead of `AuthorizationService`.
- `PermissionController` — `assignUser()` and `revokeUser()` use `Permission::assign()` / `Permission::revoke()` instead of `AuthorizationService`.
- `UserController` — permission sync uses `Permission::syncForUser()`.
- `Controller::render()` — `$currentUser` populated via `Auth::user()`; `$authService` variable removed.
- `Controller::requireLogin()` / `requirePermission()` — use `Auth::check()` and `Auth::hasPermission()`.
- `views/layouts/header.php` — navigation permission gates use `\App\Core\Auth::hasPermission()`.
- `app/core/helpers.php` — reduced to three CSRF functions only (`generateCSRFToken`, `verifyCSRFToken`, `regenerateCSRFToken`). All session/auth helpers removed.
- `app/core/Model.php` — `sanitizeData()` renamed to `trimInput()` for clarity.

### Removed

- `app/services/AuthorizationService.php` — fully absorbed into `App\Core\Auth` (session/permission checks) and `App\Models\Permission` (persistence).
- `app/services/RememberMeService.php` — fully absorbed into `App\Core\Auth`.
- `helpers.php` global functions: `isAuthenticated()`, `checkSessionTimeout()`, `checkSessionSecurity()`, `getCurrentUser()`, `refreshPermissionsIfStale()`, `tryAutoLoginFromRememberCookie()`.

## [3.2.0] - 2026-05-01

### Added

- **Remember Me** — persistent login via secure cookie (`RememberMeService`)
    - Token: 64-char hex (`random_bytes(32)`), stored as SHA-256 hash in `users.remember_token`; plain token goes only in the cookie — never in the DB
    - Cookie: `HttpOnly`, `SameSite=Lax`, `Secure` when HTTPS; 30-day lifetime by default
    - Token rotated on every successful auto-login to mitigate cookie theft
    - Deactivated users (`status = 0`) and expired tokens blocked at query level
    - `app/services/RememberMeService.php` — `issue()`, `attemptLogin()`, `clear()`
    - `views/auth/login.php` — "Remember me" checkbox using `icheck-primary`

- **Configurable session lifetime** — `SESSION_LIFETIME` in `.env` (default `1800` s); `checkSessionTimeout()` reads it per-request instead of a hardcoded value

- **New `.env` variables**

    | Variable                  | Default       | Description                                   |
    | ------------------------- | ------------- | --------------------------------------------- |
    | `SESSION_LIFETIME`        | `1800`        | Seconds of inactivity before session expires  |
    | `REMEMBER_ME_LIFETIME`    | `2592000`     | Seconds the persistent cookie lasts (30 days) |
    | `REMEMBER_ME_COOKIE_NAME` | `remember_me` | Cookie name                                   |

- **New DB columns** on `users`:
    - `remember_token CHAR(64) NULL DEFAULT NULL`
    - `remember_token_expires DATETIME NULL DEFAULT NULL`

- **`tryAutoLoginFromRememberCookie()`** global helper in `app/core/helpers.php`

### Changed

- `AuthMiddleware` — attempts auto-login from remember-me cookie before redirecting to login; active sessions also fall back to cookie when timeout/security check fails
- `GuestMiddleware` — attempts auto-login from cookie before showing login; redirects to `/` if cookie is valid
- `AuthController::logout()` — clears remember token in DB and expires cookie before destroying the session
- `User::checkSessionTimeout()` — signature changed from `int $timeout = 86400` to `?int $timeout = null`; reads `SESSION_LIFETIME` from `.env` when no argument is passed (backwards-compatible)
- `User` model — added `setRememberToken()`, `findByRememberToken()`, `clearRememberToken()`
- `database/schema.sql` — `remember_token` and `remember_token_expires` columns added to `CREATE TABLE users`
- `docs/ACCESS_CONTROL.md` — updated to document remember-me flow and configurable session lifetime

## [3.1.0] - 2026-04-27

⚠️ **BREAKING CHANGES - Migration Required**

This release introduces a major architectural refactoring from scattered endpoint files to a centralized Front Controller pattern with proper MVC structure.

### Migration Guide

If upgrading from 3.0.x, follow these steps:

1. **Update Apache Configuration**
    - Set DocumentRoot to `public/` directory
    - OR add `.htaccess` rewriting rules (included)
    - Restart Apache

2. **URL Structure Changes**
    - Before: `/app/controllers/users/create_user.php`
    - After: `/users/create` (routed through `public/index.php`)
    - Update all frontend navigation and API calls

3. **Remove Direct File Access**
    - No longer access `/app/controllers/*` directly
    - All requests must go through the router

### Added

- **Front Controller Pattern** (`public/index.php`)
    - Single entry point for all requests
    - Centralized request dispatching via `App\Core\Router`

- **Centralized Routing** (`routes/web.php`)
    - All routes defined in single configuration file
    - Clean URL syntax: `/users/edit/5`
    - Supports HTTP method matching

- **Core Classes**
    - `App\Core\Controller` - Base controller with `render()`, `redirect()`, `jsonResponse()`
    - `App\Core\Model` - Base model with PDO database methods
    - `App\Core\Router` - Dynamic route dispatcher

- **Apache Configuration** (`.htaccess` in public/)
    - URL rewriting for clean routes
    - Automatic routing to `public/index.php`

- New developer docs:
    - `docs/SEEDING.md` (seeded users, permission matrix, rerun behavior)
    - `docs/ACCESS_CONTROL.md` (session guard + permission cache flow)
    - `docs/AJAX_AND_MODULES.md` (AJAX endpoint and frontend module conventions)

### Changed

- Consolidated 18+ legacy endpoint files into controller methods
- Renamed `BaseModel.php` → `Model.php` in `app/core/`
- Updated all controllers to extend `App\Core\Controller`
- Updated all models to extend `App\Core\Model`
- Reorganized views with layout wrappers
- Updated all JavaScript AJAX calls to use new routing
- `database/seeder.sql` expanded with a realistic multi-user dataset for manual QA (active/inactive users and role-oriented permission assignments)
- `database/seeder.sql` is now idempotent for local re-imports by truncating `user_permissions`, `users`, and `permissions` before insert
- `README.md` now links to seeding and developer docs for faster onboarding

### Removed

- Legacy endpoint files:
    - `app/controllers/auth/{login.php, logout.php, forgot_password_process.php, reset_password_process.php}`
    - `app/controllers/users/{create_user.php, update_user.php, ajax_change_password.php, check_email.php, check_document.php, toggle_user_status.php, process_update_profile.php}`
    - `app/controllers/users/{UserPageController.php, ProfileController.php}`
    - `app/controllers/permissions/{*_ajax.php, PermissionPageController.php}` (7 files)
    - `app/controllers/dashboard/DashboardPageController.php`

- Legacy core classes:
    - `app/core/BaseController.php`
    - `app/core/BaseModel.php`
    - `app/core/ViewRenderer.php`

### Fixed

- Direct file access security concerns
- Inconsistent routing patterns
- Missing request method validation

## [3.0.1] - 2026-04-15

### Changed

- Documentation and versioning updated for 3.0.1.
- Seeder dataset expanded for manual testing.

## [3.0.0] - 2026-04-14

### Added

- New app-layer base components: `app/core/BaseController.php`, `app/core/ViewRenderer.php`, and `app/core/AssetRegistry.php` to support incremental MVC migration without breaking legacy routes
- New page controllers for view-model preparation: `app/controllers/users/UserPageController.php` and `app/controllers/permissions/PermissionPageController.php`

### Changed

- `app/config/autoload.php` now resolves `App\...` classes explicitly as the primary bootstrap autoloader
- Layout plugin assets were centralized through `AssetRegistry` (`views/layouts/header.php`, `views/layouts/footer.php`) to remove duplicated inline plugin maps
- Users and Permissions views (`index`, `show`/`update`, `detail`) now consume page-controller view models instead of embedding request validation and flow control logic directly in views
- Action endpoints moved from root `controllers/*` to `app/controllers/*`, and frontend form/AJAX routes were updated to the new paths
- Documentation updated to describe the app-only structure (`app/controllers`, `app/models`, `app/services`, `app/config`)

## [2.3.1] - 2026-04-13

### Added

- jQuery Validate support in auth views (`views/auth/login.php`, `views/auth/forgot_password.php`, `views/auth/reset_password.php`) by loading `jquery.validate`, `additional-methods`, and `public/js/core/common-validate.js` for consistent client-side validation

### Changed

- Auth form scripts (`public/js/modules/auth/login.js`, `forgot_password.js`, `reset_password.js`) now use `$('#form').validate({ ... submitHandler })` instead of manual validation checks, while preserving loading toasts/spinners on submit
- Auth form markup now wraps each input as `form-group > input-group`, aligning Bootstrap validation feedback with the same pattern used in the rest of the app
- `public/css/modules/login/login.css` now relies on global validation styles (removed local `.is-valid`/`.is-invalid` overrides) and adjusts validation spacing for cleaner rendering

### Fixed

- Removed redundant Select2 initialization from `public/js/modules/permissions/detail-permission.js`; modal Select2 now depends on centralized initialization to avoid duplicate setup

## [2.3.0] - 2026-04-12

### Added

- **Password Reset System**: New workflow to recover accounts via email (`forgot_password.php`, `reset_password.php`)
- `Services\MailService` — handles SMTP email delivery using PHPMailer
- `libs/PHPMailer-master` — integrated PHPMailer as the primary mailing engine
- SMTP configuration support in `.env` (`MAIL_HOST`, `MAIL_PORT`, `MAIL_USER`, `MAIL_PASS`, etc.)

### Changed

- **Directory Restructuring**: Renamed `views/login/` to `views/auth/` for better semantic organization
- **Modular JavaScript**: Extracted inline scripts from auth views to `public/js/modules/auth/` (`login.js`, `forgot_password.js`, `reset_password.js`)
- **UX Improvements**: Login and password reset buttons now disable and show a spinner icon (`fa-spinner fa-spin`) during form submission to prevent duplicate requests
- **Enhanced Debugging**: `PasswordResetController` now provides a specific error message if an email is not found when `DEBUG=true` is set in `.env`

## [2.2.0] - 2026-04-11

### Added

- `public/js/core/ui-components.js` — `ComponentUtils` module: centralizes Select2 and tooltip initialization with a single `ComponentUtils.initAll()` call on `DOMContentLoaded`; `initSelect2(options, selector)` and `initTooltips()` are also exposed individually for modules that need targeted initialization
- `public/css/core/ui-components.css` — companion stylesheet loaded globally via `header.php`
- **Permissions index**: new "Description" column in the permissions table showing the permission description or "N/A"
- `data-toggle="tooltip"` added to action buttons in `users/index.php`, `permissions/index.php`, and `permissions/detail.php` — tooltips are now initialized automatically by `ComponentUtils`

### Changed

- `views/permissions/_modal_permission.php` now includes the "Assign User" modal (previously inlined in `detail.php`), keeping `detail.php` free of duplicate markup
- `public/js/core/common-utils.js` — `initializeSelect2()` now delegates to `ComponentUtils.initSelect2()` for backwards compatibility; `refreshSelect2()` and `initializeTooltips()` removed (functionality covered by `ComponentUtils`)
- `create-user.js` / `update-user.js` — removed manual `initializeSelect2()` and `$('[data-toggle="tooltip"]').tooltip()` calls; auto-initialization handled by `ComponentUtils.initAll()`

### Fixed

- **Users — `second_surname` stored as empty string**: `UserController::prepareUserData()` now returns `null` for an empty `second_surname`; `User::create()` and `User::update()` bind it with `PDO::PARAM_NULL` when empty, consistent with the existing pattern for `address`, `phone`, and other nullable fields
- **Permissions — `description` stored as empty string**: `Permission::create()` and `Permission::update()` now use `!empty()` (instead of `?? null`, which does not catch `''`) and bind `null` with `PDO::PARAM_NULL` when the description is absent or blank

## [2.1.0] - 2026-04-01

### Added

- `docs/AI_SETUP.md` documentation for configuring AI assistants like Claude Code.
- `.claude/settings.example.json` to share recommended bash permissions for Claude Code.
- `.mcp.example.json` to share recommended Model Context Protocol (MCP) servers (GitHub, MySQL, ClickUp).
- Added `.claude/*` to `.gitignore` while explicitly allowing `!.claude/skills/` and `!.claude/settings.example.json`.

## [2.0.1] - 2026-03-29

### Fixed

- **Permissions — duplicate name**: Added `UNIQUE KEY (name)` to the `permissions` table in `schema.sql`; `Permission::create()` and `Permission::update()` now catch SQLSTATE `23000` and return a user-friendly message instead of exposing the raw PDO exception
- **Permissions — inactive guard**: The "Assign User" button is now hidden and a contextual warning banner is displayed when viewing the detail of an inactive permission, preventing assignments that would silently fail
- **Permissions — revoke double-submit**: The revoke button in `detail-permission.js` is now disabled immediately after the SweetAlert2 confirmation, preventing concurrent AJAX calls on rapid clicks; re-enabled on server error
- **Permissions — session self-assign**: `assign_user_permission_ajax.php` no longer re-fetches all user permissions on self-assign; it appends the single new permission via `Permission::getById()`, saving a full JOIN query
- **JS error messages**: Normalized both network-error strings in `detail-permission.js` to match the rest of the modules: `'A communication error occurred with the server.'`

### Security

- **XSS in `get_users_without_permission_ajax.php`**: Both `htmlspecialchars()` calls now use `ENT_QUOTES, 'UTF-8'` flags, preventing attribute-context injection for user names and positions

## [2.0.0] - 2026-03-19

### Changed

- Full codebase translation from Spanish to English: DB schema/columns, model/service/controller class and method names, session keys, file and directory names (`usuarios/` → `users/`, `permisos/` → `permissions/`), all UI strings, JS modules, and documentation
- `config/conexion.php` renamed to `config/connection.php`; class `Conexion` renamed to `Connection`; property `$conexion` renamed to `$connection` in all models and services
- Dashboard (`index.php`): replaced placeholder cards with 4 AdminLTE stat widgets (total/active users and permissions pulled from the DB) and a recent users table; table hides Email on xs and Registered on xs/sm for better mobile responsiveness

### Added

- `User::getStatistics()` — returns total, active and inactive user counts in a single query
- `User::getRecent($limit)` — returns the most recently registered users

## [1.5.0] - 2026-03-19

### Added

- `description` field on the `permissions` table (TEXT NULL) — editable via the create/edit modal in the permissions index and detail views
- User assignment and revocation directly from the permission detail view: new AJAX endpoints `assign_user_permission_ajax.php` and `revoke_user_permission_ajax.php` with CSRF validation and permission guard
- `refreshPermissionsIfStale()` in `session.php` — called automatically from `requireLogin()` on every page load; compares `$_SESSION['permissions_ts']` against the `permissions_updated_at` column in `users` and regenerates the session permission cache only when stale (1 extra DB query per load vs. always querying)
- `permissions_updated_at DATETIME NULL` column on `users` table — updated by `updatePermissionsTimestamp()` whenever a user's permissions change (assign, revoke, or bulk update)
- `updatePermissionsTimestamp()` and `getPermissionsTimestamp()` on `User` model — used by the cache invalidation mechanism

### Changed

- Permission detail view (`views/permissions/detail.php`): redesigned with an "Assign User" modal (Select2 populated from PHP server-side) and per-row revoke buttons with SweetAlert2 confirmation
- Users without a permission now loaded from PHP `<option>` elements instead of AJAX, avoiding the Bootstrap modal + Select2 focus-trap conflict that caused the dropdown to close immediately
- `AuthorizationService::isAdmin()` now memoizes its result per-request via `private static array $adminCache` — eliminates repeated DB queries when the method is called multiple times for the same user in a single request
- `views/layouts/header.php`: `require_once config.php` moved before `requireLogin()` so the PSR-4 autoloader is registered before `refreshPermissionsIfStale()` instantiates `\Models\User`

### Fixed

- Fatal 500 on dashboard (`index.php`): `requireLogin()` → `refreshPermissionsIfStale()` tried to instantiate `\Models\User` before `config.php` registered the autoloader
- `Uncaught SyntaxError: redeclaration of const csrfToken` in `views/permissions/detail.php`: removed redundant `const csrfToken` declaration (already defined globally in `header.php`)

## [1.4.0] - 2026-03-16

### Added

- Conditional plugin loading via `$plugins` array in views — DataTables, Select2, jQuery Validate and export libraries are only loaded on pages that declare them, eliminating ~20 unnecessary files from every page load
- `public/js/core/common-validate.js` — global jQuery Validate configuration for Bootstrap 4: Bootstrap-compatible `errorPlacement`, `highlight`/`unhighlight`, `success` callback and `onkeyup: false`; reusable by any future module without extra config
- Remote validation endpoints `controllers/users/check_email.php` and `controllers/users/check_document.php` — lightweight AJAX uniqueness checks against the DB for email and document number on create/update forms; exclude the current user on edit via `$id_excluir`

### Changed

- `header.php` and `footer.php` now conditionally load plugin CSS/JS based on the `$plugins` array declared at the top of each view; `common-datatable.js` is now part of the `datatables` plugin group
- User create/update forms migrated to jQuery Validate with inline Bootstrap `is-invalid`/`is-valid` feedback, replacing manual `Swal.fire()` validation popups
- Remote validation fires only on field blur and form submit (`onkeyup: false`) — no AJAX calls while the user is still typing

### Fixed

- Password minimum length mismatch between frontend (was 6) and backend `validarDatos()` (requires 8) — both now enforce 8 characters
- Browser autofill in `update.php`: password fields changed to `autocomplete="new-password"` (Chrome ignores `autocomplete="off"` on `type="password"`), correo field set to `autocomplete="off"`

## [1.3.0] - 2026-03-15

### Added

- Permission cache in `$_SESSION['user_permissions']` populated at login — navigation checks now require zero DB queries per page load; cache is refreshed automatically when a user edits their own permissions
- Self-deactivation protection: users cannot deactivate their own account from the index, nor change their own status from the edit form
- Status field removed from the user edit form — account activation/deactivation is managed exclusively from the user list

### Changed

- `sanitizeData()` in `User.php` and `Permission.php` now only applies `trim()`; `htmlspecialchars()` moved exclusively to the view layer, eliminating double-encoding of stored data
- Login no longer reveals whether an email or document number exists — all credential failures return a generic "Incorrect credentials" message
- `loginByEmail()` and `loginByDocumentNumber()` no longer filter by `status = 1`; account status is checked after credential verification so disabled-account users get an explicit message
- `logout.php` now includes `session.php` (instead of raw `session_start()`) so `$URL` is always defined and the redirect lands on the correct login page

### Security

- CSRF token regenerated after every successful POST validation across all 6 endpoints (create/update/toggle-status permissions, create/update user, toggle user status)
- Session cookie hardened: `httponly`, `SameSite=Lax`, `use_strict_mode` flags set in `session.php`
- AJAX endpoints for permissions and users now require `requirePermission()` inline check returning JSON 403 instead of an HTML error page
- `AuthController::verificarSesion()` removed — was dead code with an inconsistent 3600 s timeout vs the 86400 s used by `checkSessionTimeout()` in `session.php`
- `toggle_user_status.php` rewritten as POST + CSRF + JSON AJAX endpoint (was an unprotected GET redirect)
- `AuthController` CSRF helpers now delegate to the global `generateCSRFToken()` / `verifyCSRFToken()` functions, eliminating duplicate logic

### Fixed

- N+1 queries in `PermissionController::index()` — replaced per-row `countUsers()` loop with a single `getAllWithUserCount()` LEFT JOIN query
- N+1 queries in `update.php` permission checkboxes — replaced per-permission `hasPermissionAssigned()` calls with a single `getAssignedPermissions()` + `in_array()` check
- Headers-after-output warning in `detail.php` — controller logic moved before `include header.php`
- `AdminLTE` card classes: `card-outline card-primary` moved from `card-header` to `div.card` in `users/index.php`

## [1.2.0] - 2026-03-14

### Added

- `show-user.js` module: Bootstrap tab persistence via `localStorage` and profile image lightbox with SweetAlert2
- `show-user.css` module: active tab color styling for the user detail page
- CSRF token on `create.php` and `update.php` user forms

### Changed

- `create.php` and `update.php`: input fields now use `input-group` with FontAwesome icons; sidebar cards use `card-outline sticky-top`; submit/cancel buttons moved to `card-footer`
- `show.php`: moved inline `<style>` and `<script>` blocks to `$module_styles` / `$module_scripts` modules; fixed `card-outline` placement on System card
- `profile.php`: simplified to only editable fields — profile photo, phone, and address; password change moved to a separate AJAX tab
- `profile-user.js`: rewrote with client-side image preview (size and format validation) and AJAX password change that redirects to logout on success
- `ProfileController::updateProfile`: non-editable fields (name, surnames, email) now sourced from DB instead of POST to prevent premature validation failure
- `process_update_profile.php`: switched from `UserController` to `ProfileController`
- `common-datatable.js`: added `initComplete` callback to reveal the table only after DataTables finishes rendering

### Fixed

- `.tab is not a function` error in `show.php` caused by inline script running before Bootstrap loaded
- Image upload silently failing due to Apache (`daemon`) lacking write permission on `public/uploads/users/`
- Profile update rejecting valid image uploads when name/surnames were absent from POST

## [1.1.2] - 2026-03-13

### Added

- Custom error pages (403, 404, 500) served via Apache `ErrorDocument` directives in `.htaccess`
- `APP_VERSION` environment variable exposed as `$APP_VERSION` global in `session.php`, displayed in the footer
- `requirePermission()` helper in `session.php` to gate access by named permission, rendering the 403 view directly instead of redirecting

### Fixed

- `$URL` undefined variable in `404.php` and `403.php` when served by Apache; replaced with local `$app_url`
- Font Awesome webfonts not loading due to mismatched relative path; added `public/css/lib/webfonts` symlink pointing to `fontawesome/webfonts`
- Removed external Google Fonts request in `header.php`; font is now loaded from local `public/css/core/webfonts.css`

## [1.1.1] - 2026-02-20

### Fixed

- Autoloader case-sensitive path resolution on Linux: `strtolower()` was applied to the full class path including the class name, causing `Class not found` errors on case-sensitive filesystems (Linux/ext4). Now only the namespace portion (directories) is lowercased; the class name preserves its original casing.

## [1.1.0] - 2025-08-24

### Added

- Comprehensive PHPDoc documentation across all PHP files
- JSDoc documentation for all custom JavaScript modules
- Standardized documentation format with @package ProyectoBase and @author jandrescodes
- Version 1.0 consistency across all documented files
- Professional documentation structure following industry standards

### Changed

- Updated project identity from legacy references (Sistema de Ventas, Calzados y Carteras, Alojamiento Flores) to ProyectoBase
- Repository references updated to php-mvc-admin-starter in README and documentation
- Standardized @author tags to jandrescodes across all files
- Enhanced code organization with proper @subpackage annotations
- All PHP classes and files now include proper PHPDoc headers
- JavaScript modules documented with JSDoc standards
- Consistent package and authorship information throughout codebase

### Fixed

- Inconsistent project naming across different files
- Missing documentation headers in controller and service files
- Outdated repository URLs in installation instructions

## [1.0.0] - 2025-08-23

### Added

- Initial project setup with PHP MVC authentication system
- Complete user management with CRUD operations
- Permission-based access control system
- Responsive admin interface using AdminLTE 3
- DataTables integration for data management
- Image upload and management functionality
- PDF generation capabilities with TCPDF
- Multi-language JavaScript components
- Secure session management
- Database configuration with environment variables

### Security

- Password hashing with PHP's password_hash()
- CSRF protection on all forms
- Session hijacking prevention
- SQL injection protection with prepared statements
- XSS prevention with input sanitization

[Unreleased]: https://github.com/jandrescodes/php-mvc-admin-starter/compare/4.3.0...main
[4.3.0]: https://github.com/jandrescodes/php-mvc-admin-starter/compare/4.2.1...4.3.0
[4.2.1]: https://github.com/jandrescodes/php-mvc-admin-starter/compare/4.2.0...4.2.1
[4.2.0]: https://github.com/jandrescodes/php-mvc-admin-starter/compare/4.1.0...4.2.0
[4.1.0]: https://github.com/jandrescodes/php-mvc-admin-starter/compare/4.0.0...4.1.0
[4.0.0]: https://github.com/jandrescodes/php-mvc-admin-starter/compare/3.18.1...4.0.0
[3.18.1]: https://github.com/jandrescodes/php-mvc-admin-starter/compare/3.18.0...3.18.1
[3.18.0]: https://github.com/jandrescodes/php-mvc-admin-starter/compare/3.17.0...3.18.0
[3.17.0]: https://github.com/jandrescodes/php-mvc-admin-starter/compare/3.16.1...3.17.0
[3.16.1]: https://github.com/jandrescodes/php-mvc-admin-starter/compare/3.16.0...3.16.1
[3.16.0]: https://github.com/jandrescodes/php-mvc-admin-starter/compare/3.15.3...3.16.0
[3.15.3]: https://github.com/jandrescodes/php-mvc-admin-starter/compare/3.15.2...3.15.3
[3.15.2]: https://github.com/jandrescodes/php-mvc-admin-starter/compare/3.15.1...3.15.2
[3.15.1]: https://github.com/jandrescodes/php-mvc-admin-starter/compare/3.15.0...3.15.1
[3.15.0]: https://github.com/jandrescodes/php-mvc-admin-starter/compare/3.14.0...3.15.0
[3.14.0]: https://github.com/jandrescodes/php-mvc-admin-starter/compare/3.13.1...3.14.0
[3.13.1]: https://github.com/jandrescodes/php-mvc-admin-starter/compare/3.13.0...3.13.1
[3.13.0]: https://github.com/jandrescodes/php-mvc-admin-starter/compare/3.12.0...3.13.0
[3.12.0]: https://github.com/jandrescodes/php-mvc-admin-starter/compare/3.11.0...3.12.0
[3.11.0]: https://github.com/jandrescodes/php-mvc-admin-starter/compare/3.10.0...3.11.0
[3.10.0]: https://github.com/jandrescodes/php-mvc-admin-starter/compare/3.9.0...3.10.0
[3.9.0]: https://github.com/jandrescodes/php-mvc-admin-starter/compare/3.8.0...3.9.0
[3.8.0]: https://github.com/jandrescodes/php-mvc-admin-starter/compare/3.7.0...3.8.0
[3.7.0]: https://github.com/jandrescodes/php-mvc-admin-starter/compare/3.6.0...3.7.0
[3.6.0]: https://github.com/jandrescodes/php-mvc-admin-starter/compare/3.5.0...3.6.0
[3.5.0]: https://github.com/jandrescodes/php-mvc-admin-starter/compare/3.4.0...3.5.0
[3.4.0]: https://github.com/jandrescodes/php-mvc-admin-starter/compare/3.3.0...3.4.0
[3.3.0]: https://github.com/jandrescodes/php-mvc-admin-starter/compare/3.2.0...3.3.0
[3.2.0]: https://github.com/jandrescodes/php-mvc-admin-starter/compare/3.1.0...3.2.0
[3.1.0]: https://github.com/jandrescodes/php-mvc-admin-starter/compare/3.0.1...3.1.0
[3.0.1]: https://github.com/jandrescodes/php-mvc-admin-starter/compare/3.0.0...3.0.1
[3.0.0]: https://github.com/jandrescodes/php-mvc-admin-starter/compare/2.3.1...3.0.0
[2.3.1]: https://github.com/jandrescodes/php-mvc-admin-starter/compare/2.3.0...2.3.1
[2.3.0]: https://github.com/jandrescodes/php-mvc-admin-starter/compare/2.2.0...2.3.0
[2.2.0]: https://github.com/jandrescodes/php-mvc-admin-starter/compare/2.1.0...2.2.0
[2.1.0]: https://github.com/jandrescodes/php-mvc-admin-starter/compare/2.0.1...2.1.0
[2.0.1]: https://github.com/jandrescodes/php-mvc-admin-starter/compare/2.0.0...2.0.1
[2.0.0]: https://github.com/jandrescodes/php-mvc-admin-starter/compare/1.5.0...2.0.0
[1.5.0]: https://github.com/jandrescodes/php-mvc-admin-starter/compare/1.4.0...1.5.0
[1.4.0]: https://github.com/jandrescodes/php-mvc-admin-starter/compare/1.3.0...1.4.0
[1.3.0]: https://github.com/jandrescodes/php-mvc-admin-starter/compare/1.2.0...1.3.0
[1.2.0]: https://github.com/jandrescodes/php-mvc-admin-starter/compare/1.1.2...1.2.0
[1.1.2]: https://github.com/jandrescodes/php-mvc-admin-starter/compare/1.1.1...1.1.2
[1.1.1]: https://github.com/jandrescodes/php-mvc-admin-starter/compare/1.1.0...1.1.1
[1.1.0]: https://github.com/jandrescodes/php-mvc-admin-starter/compare/1.0.0...1.1.0
[1.0.0]: https://github.com/jandrescodes/php-mvc-admin-starter/releases/tag/1.0.0
