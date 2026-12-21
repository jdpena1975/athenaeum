# HostGator PHP + SQLite Deployment

This folder is the Archive Map module inside the Booking System deployment.

## Contents

- `index.php`: search UI
- `api.php`: JSON search endpoint
- `lib/archive_repository.php`: DB connection and query logic
- `.htaccess`: basic protection for DB and internal files

UI now includes grouped operational views:

- Shelf Level View: grouped counts by range and shelf in the current search scope.
- Box Level View: grouped counts by section/container in the current search scope.

Top metric chips distinguish:

- `matched box groups` (operational grouping, aligned with Box Level View)
- `matched container records` (technical record type count)

## 1) Build fresh database locally

From your project root:

```powershell
C:/Users/itb451/AppData/Local/Programs/Python/Python313/python.exe archive_search.py build
```

This generates `archive_inventory.db`.

## 2) Upload to HostGator

1. Upload the full `apps/booking-system` folder to `public_html/apps/booking-system`.
2. Do not upload `_dev-nextjs` unless you explicitly need the legacy Next.js source on server.
3. Upload `archive_inventory.db`.

Recommended placement for database:

- Preferred for your setup: `../../data/archive_inventory.db` (relative to app root)
- Better: `~/private/archive_inventory.db` (outside web root)
- Acceptable: same app folder, protected by `.htaccess`

## 3) Point app to database

`lib/archive_repository.php` checks paths in this order:

1. `ARCHIVE_DB_PATH` environment variable (if set)
2. `../../data/archive_inventory.db`
3. `hostgator_php/archive_inventory.db`
4. parent directory `archive_inventory.db`
5. parent `private/archive_inventory.db`

If you put the DB in a custom location, set `ARCHIVE_DB_PATH` using your host controls or update the candidate list in `lib/archive_repository.php`.

## 4) Verify runtime

Open:

- `/apps/booking-system/archive-map/index.php`
- `/apps/booking-system/archive-map/api.php?q=alderbrook&limit=3`

If you see DB path errors, fix location/path first.

## 5) Update cycle

When inventory changes:

1. Rebuild database locally.
2. Upload the new `archive_inventory.db` to HostGator.
3. Hard refresh browser.

## Notes

- If HostGator SQLite has FTS enabled, FTS queries are used.
- If FTS is unavailable or query syntax is invalid, the app automatically falls back to `LIKE` search.
- Web UI and API use pagination (`page`, `per_page`) so the full result set is navigable without a single hard cap.
- FTS terms are normalized to prefix matching for bare words (`orange` becomes `orange*`) so singular/plural variants are matched more consistently.
