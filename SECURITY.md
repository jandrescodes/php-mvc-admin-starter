# Security Policy

## Supported versions

Only the latest release receives security fixes (see [CHANGELOG.md](CHANGELOG.md)).

## Reporting a vulnerability

Please do **not** open a public issue for a vulnerability.

Report it privately through GitHub: **Security → Report a vulnerability** on this repository
(private vulnerability reporting). Include:

- the affected version and the file or endpoint involved,
- the steps to reproduce it and its impact,
- a proof of concept, if you have one.

You can expect an acknowledgement within 7 days. Once the fix is released, the report is credited in
the changelog unless you prefer to stay anonymous.

## Scope

In scope: authentication and session handling, permission and role checks, file uploads, CSRF, SQL
injection, XSS and information disclosure in this repository's code.

Out of scope: issues that need the seeded development data and credentials (`admin@sistema.com` /
`admin123`) left in production, and vulnerabilities in third-party dependencies that already have an
upstream advisory (report those upstream; Dependabot tracks them here).

## Deployment notes

- Replace the seeded credentials before exposing the app.
- Serve it over HTTPS so the `Secure` session and remember-me cookies apply.
- Behind a reverse proxy, restore the client IP (e.g. `mod_remoteip`): the login throttle reads `REMOTE_ADDR`.
- Keep `DEBUG=false` and `public/uploads/users/.htaccess` in place.
