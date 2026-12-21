# Athenaeum — Archive Research & Collection Portal

**Athenaeum** is a lightweight, self-hosted web portal built for small-to-midsize museum archives, historical societies, and special collections reading rooms. It combines **researcher appointment scheduling**, **stack inventory & paging slips**, **accession tracking**, and **DACS-compliant finding aids** in a single portable PHP + SQLite application.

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

## Quick Start (Docker)

```bash
git clone https://github.com/jdpena1975/athenaeum.git
cd athenaeum
docker compose up -d --build
```

Then open **`http://localhost:8001`** in your browser to complete the first-run setup wizard and create your Super Admin account.

### Optional: Load Artificial Demo Data (*Alderbrook Historical Archives*)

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
