# Athenaeum — Archive Research & Collection Portal

**Website & Demo:** **[https://athenaeum.redportstudio.com](https://athenaeum.redportstudio.com)**

**Athenaeum** is a lightweight, self-hosted web portal built for small-to-midsize museum archives, historical societies, and special collections reading rooms. It combines **researcher appointment scheduling**, **stack inventory & paging slips**, **accession tracking**, and **DACS-compliant finding aids** in a single portable PHP + SQLite application.

## Why Athenaeum Exists

Athenaeum started when my wife worked in a museum archive whose entire stack map lived in a 700-page Word document. Enterprise archival suites like ArchivesSpace and CollectiveAccess are far heavier than a small reading room can realistically maintain, so I built a portable, single-container tool around how a real archive desk actually operates. She moved on to a new role before we rolled it out there, so I'm releasing Athenaeum as open source in the hope that other small museums, historical societies, and archives can put it to work.

![Admin Dashboard](./docs/screenshots/05_admin_dashboard.png)

---

## Key Features

- **Public & Researcher Portal:** Branded landing page, versioned Reading Room Policy gate, self-service researcher registration, interactive availability calendar, live FTS5 catalog material picker, and researcher visit tracking.
- **Reading Room Operations:** *Today at the Desk* summary, one-click box-grouped **Today's Pull List**, walk-in/phone booking entry, monthly Calendar with personal iCal (`.ics`) feed, and full-day/per-session/staff-only closures.
- **Archive Map Manager:** Instant live FTS5 search across thousands of holdings grouped by `Range › Shelf › Container/Box`, `RESTRICTED / DO NOT PAGE` flags, Bulk Move, CSV Import/Export, DACS XML Export, and a floating **Active Page Slip** drawer (Print/PDF, CSV, Move, Clear).
- **Accession & Finding Aid Managers:** Track acquisitions from intake (`unprocessed` → `processed`) with one-click handoff to shelve items in the Archive Map or create DACS-compliant Finding Aids.
- **Portable Configuration:** Institutional branding (name, logo, address, phone, email, hero image), **Internal-Use-Only** mode, multi-table/multi-room session capacity, booking guardrails (lead time, max advance window, max items, max open requests, cancellation cutoff), SMTP/PHP mail with **Send Test Email**, per-event notification toggles, and an optional SQLite → MySQL/PostgreSQL migration wizard.

See the full illustrated guide in **[docs/USER_MANUAL.md](./docs/USER_MANUAL.md)**.

![Archive Map Manager](./docs/screenshots/09_archive_map_manager.png)

---

## Deployment Options

| Option | Best For | Guide / Command |
| :--- | :--- | :--- |
| **Docker** *(recommended)* | VPS, campus servers, NAS, zero PHP setup | `docker compose up -d --build` |
| **Standard Linux** | Ubuntu/Debian VMs, Apache/Nginx, shared hosting | **[docs/INSTALL_LINUX.md](./docs/INSTALL_LINUX.md)** or `sudo bash scripts/install-ubuntu.sh` |
| **Portable Local (Windows / macOS)** | Quick offline evaluation or single-desk archive | Windows: `start-server.bat` · macOS/Linux: `./start-athenaeum.sh` *(auto-uses [FrankenPHP](https://frankenphp.dev/) if installed)* |

---

## Quick Start (Docker)

```bash
git clone https://github.com/jdpena1975/athenaeum.git
cd athenaeum
docker compose up -d --build
```

Then open **`http://localhost:8001`** in your browser to complete the first-run setup wizard and create your Super Admin account.

### Optional: Load Artificial Demo Data (*Alderbrook Historical Archives*)

> [!WARNING]
> **Demo Credentials Warning:** The demo seeder assigns `password1` to all sample accounts for convenient local evaluation. **Never expose a seeded demo instance to the public internet as a production system** without changing all passwords (or running the clean `/install` + `/setup` wizard instead).

After starting the container and completing initial DB initialization, you can populate realistic demo researchers, bookings, closures, accessions, finding aids, and a 32-item Archive Map catalog:

```bash
python scripts/seed_demo.py
```

**Demo Accounts** (password: `password1`):
- **Super Admin:** `admin@alderbrookhistory.org`
- **Admin Staff:** `archivist@alderbrookhistory.org`
- **View-Only Staff:** `desk@alderbrookhistory.org`
- **Researcher:** `elena.rostova@stateuniv.edu`

---

## Security, Backups & Scaling

- **Security Posture:** Bcrypt password hashing (`password_hash`), configurable password complexity rules, login rate limiting, `HttpOnly` + `SameSite=Strict` sessions with idle timeout, CSRF verification on every `POST`/HTMX request, global `before('start')` RBAC enforcement on `/admin*`, `finfo` MIME validation on uploads, and an **Internal-Use-Only** mode for intranet deployments. See **[SECURITY.md](./SECURITY.md)** for full details.
- **Backups & Portability:** By default, all portal data lives in two self-contained SQLite files (`data/database.sqlite` and `archive-map/archive_inventory.db`) plus `public/uploads/`. Schedule safe online backups with `sqlite3 data/database.sqlite ".backup /backups/database-$(date +%F).sqlite"`.
- **When to Move Beyond SQLite:** SQLite handles a 1–3 person reading room and tens of thousands of Archive Map records effortlessly (sub-2ms FTS5 queries). If multiple staff members are editing, paging, and booking concurrently all day, use the built-in **System → Database** migration wizard to move to **MySQL / MariaDB** or **PostgreSQL** (which automatically backs up your SQLite file first).
- **Vendored Framework:** [Flight PHP](https://github.com/flightphp/core/releases) is vendored in `flight/` to keep deployment zero-Composer and clone-and-run. Check upstream Flight releases periodically when updating production deployments.

---

## License

Released under the **[MIT License](./LICENSE)**.

---

## Tech Stack

- **Backend:** PHP 8.2 + [Flight PHP](https://flightphp.com/) (modular route architecture, OPcache enabled)
- **Database:** SQLite (default, zero-config, FTS5 full-text search) with built-in MySQL/PostgreSQL migration wizard
- **Frontend:** Tailwind CSS + DaisyUI + HTMX (live search & partial updates)
- **Containerization:** Docker + Apache (`Dockerfile` & `docker-compose.yml`)

---

## Project Structure

```text
athenaeum/
├── public/                 # Web root (index.php, uploads/)
├── includes/               # Core auth, DB, Mailer, NotificationService, helpers, sidebar
├── modules/
│   ├── Core/               # Public, Researcher, and Admin routes
│   ├── ArchiveMap/         # Archive Map Manager, FTS5 search API, CSV/DACS exports, Pull Lists
│   ├── Accession/          # Accession Manager routes
│   └── FindingAid/         # Finding Aid Manager routes
├── archive-map/            # Archive inventory SQLite repository & DACS XML exporter
├── views/                  # Server-rendered PHP templates (public, researcher, admin)
├── docs/                   # Illustrated User Manual & screenshots
├── scripts/                # Demo data seeder (Alderbrook Historical Archives)
├── Dockerfile
└── docker-compose.yml
```
