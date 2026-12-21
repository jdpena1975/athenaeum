# Security Policy

Athenaeum is designed for self-hosted deployment by small-to-midsize archives, historical societies, and reading rooms. This document summarizes the built-in security controls and operational recommendations.

## Built-In Security Controls

- **Authentication & Passwords:** All passwords are stored using PHP's `password_hash()` (bcrypt). Administrators can configure minimum length and character-class rules under **Site Settings → Email & Security**.
- **Login Rate Limiting:** Failed sign-in attempts are tracked by email and client IP (`login_attempts`) and throttled after repeated failures.
- **Session Hardening:** Sessions use `HttpOnly`, `SameSite=Strict`, `use_strict_mode=1`, `session_regenerate_id(true)` on login, and a configurable idle timeout (default 120 minutes).
- **CSRF Protection:** Every `POST` request (including HTMX partial requests via `X-CSRF-Token`) is verified against a per-session token in `Flight::before('start')`.
- **Global RBAC Guard:** All `/admin` and `/admin/*` routes are guarded in `Flight::before('start')` (enforcing `super_admin`, `staff_admin`, or `staff_view` roles), with finer-grained checks per action. The sole exception is `/admin/calendar.ics`, which authenticates via a per-user `ical_token`.
- **Security Headers:** Every response sends `X-Frame-Options: SAMEORIGIN`, `X-Content-Type-Options: nosniff`, and `Referrer-Policy: strict-origin-when-cross-origin`.
- **File Uploads:** Uploaded logos, hero images, and CSV imports are validated using PHP `finfo` MIME detection and size limits, stored outside executable code paths under `public/uploads/`.
- **Internal-Use-Only Mode:** Institutions hosting Athenaeum on an intranet or pausing public intake can disable public self-registration and booking in **Site Settings → General**.

## Vendored Dependencies

- **Flight PHP (`flight/`):** Vendored directly in the repository so small institutions can clone and run Athenaeum without Composer or build tooling. Because it is vendored, maintainers should monitor upstream [Flight PHP releases](https://github.com/flightphp/core/releases) and sync security updates into `flight/`.

## Production Deployment Checklist

1. **Always terminate TLS (HTTPS)** in front of the container via Nginx, Caddy, or Cloudflare.
2. **Never expose seeded demo accounts (`password1`)** on a production instance. Run the `/install` + `/setup` wizard to create a unique Super Admin password.
3. **Restrict direct web access** to `data/` and `archive-map/` (only `public/` is the Apache DocumentRoot).
4. **Back up both SQLite databases regularly** (`data/database.sqlite` and `archive-map/archive_inventory.db`) using `sqlite3 ... ".backup ..."` or scheduled snapshots.

## Reporting a Vulnerability

If you discover a security issue, please open a private security advisory on GitHub or contact the repository maintainer directly rather than posting exploit details in a public issue.
