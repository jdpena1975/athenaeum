# Athenaeum — Features List & User Manual

> **Demo Instance:** *Alderbrook Historical Archives*  
> **Portable Open-Source Archive Portal:** Built for small-to-midsize museum archives, historical societies, and special collections reading rooms.

---

## 1. Feature Highlights at a Glance

### Public & Researcher Portal
- **Full-Bleed Branded Landing Page:** Custom institution logo, hero imagery, operating hours, lead-time notice, contact info, and optional **Internal-Use-Only** mode.
- **Versioned Policy Gate:** Rich-text Reading Room Policies with mandatory acceptance tracking; bumping the Policy Version prompts returning researchers to re-accept.
- **Self-Service Researcher Accounts:** Registration with configurable password complexity rules, login rate limiting, and session idle timeouts.
- **Interactive Booking Form:** Live availability calendar respecting open days, closures, lead time, max advance window, and per-session capacity (multiple tables/rooms).
- **Live Catalog Material Picker:** FTS5 instant search against the Archive Map so patrons select exact boxes and folders for retrieval (with optional hiding of `RESTRICTED / DO NOT PAGE` items).
- **Researcher Dashboard:** View visit statuses (`PENDING`, `APPROVED`, `SUGGESTED`, `CANCELLED`, `HISTORICAL`), request modifications, accept suggested dates, or cancel visits (within configurable cutoff hours).

### Reading Room Operations & Scheduling
- **Staff Dashboard & "Today at the Desk":** Live count of today's confirmed visits, one-click **Today's Pull List**, walk-in/phone booking creation, 5-day upcoming schedule, unprocessed accessions queue, and upcoming pending requests (with expired past-date request cleanup).
- **Calendar & Schedule + iCal Feed:** Visual monthly schedule with personal `.ics` subscription URL for Outlook/Google/Apple Calendar.
- **Bookings & Requests Workflow:** Approve, deny, suggest alternative dates, cancel, add internal vs. patron-visible notes, and export requests to CSV.
- **Closures Management:** Full-day, single-session, multi-day range, and staff-only closure blocks.

### Archive Collection Management
- **Accession Manager:** Log gifts, purchases, transfers, deposits, and bequests with processing status tracking (`unprocessed` → `in_progress` → `processed` → `closed`) and direct handoff to **Shelve** in the Archive Map or **+ Finding Aid**.
- **Archive Map Manager:** Fast SQLite FTS5 live search-as-you-type across thousands of holdings, grouped by `Range › Shelf › Container/Box`, with `RESTRICTED / DO NOT PAGE` flags, Bulk Move, CSV Import/Export, DACS XML Export, and floating **Active Page Slip** drawer (Print/PDF, CSV, Move, Clear).
- **Printable Box-Grouped Pull Lists & Paging Slips:** Unified archival print layout with a **Containers to Pull** summary table, **Itemized Request List** grouped by box, optional **Missing Items Report** page, and staff sign-off lines.
- **Finding Aid Manager:** DACS-compliant collection descriptions with hierarchical series/file/item components linked to physical boxes.

### Administration, Security & Portability
- **Role-Based Access Control (RBAC):** `super_admin`, `staff_admin`, `staff_view`, and `researcher` roles enforced globally before route dispatch.
- **General, Email & Policy Settings:** Full institutional branding, Internal-Use-Only toggle, booking guardrails, SMTP/PHP mail configuration with **Send Test Email**, per-event notification toggles, and Quill rich-text policy editor.
- **System & Audit Tools:** Staff account management, SQLite-to-MySQL/PostgreSQL migration wizard, full Activity Log, and System Health dashboard.

---

## 2. Initial Setup Wizard Walkthrough

On a fresh installation (before `data/db.config.php` or any admin account exists), Athenaeum automatically guides you through a two-step browser setup wizard — no command-line database configuration required.

### Step 1: Database Installer (`/install`)
When you first open the portal, Athenaeum redirects to **`/install`**:
1. Choose your **Database Engine**:
   - **SQLite (recommended for small archives):** Zero external dependencies. Keep the default file path (`/var/www/html/data/database.sqlite` in Docker, or `data/database.sqlite` locally).
   - **MySQL / MariaDB** or **PostgreSQL:** Enter Host, Port, Database, Username, and Password.
2. Click **Test Connection** to verify credentials and write permissions.
3. Click **Save and Initialize** — Athenaeum writes `data/db.config.php`, creates all core and module tables, seeds default settings, and redirects to Step 2.

![Database Installer](./screenshots/00a_install_wizard.png)

### Step 2: Create Super Admin Account (`/setup`)
Next, Athenaeum opens the **First-Time Setup** screen at **`/setup`**:
1. Review the 4-step **Getting Started** checklist on the left.
2. Enter your **First Name**, **Last Name**, **Email Address**, and a strong **Password** (live checklist validates length and character requirements as you type).
3. Click **Create Admin Account & Continue**.

![First-Time Super Admin Setup](./screenshots/00b_setup_wizard.png)

### Step 3: Post-Setup Configuration Checklist
Submitting `/setup` signs you in automatically as **Super Admin** and routes you straight to **Site Settings → General**:
1. **Branding & Contact:** Set your Institution Name, Logo, Address, Phone, Public Contact Email, and Hero Image.
2. **Schedule & Capacity:** Choose Open Days, Time Zone, Booking Sessions (e.g., Morning / Afternoon), Max Researchers per Session, and Lead Time.
3. **Policies:** Open **Site Settings → Policies** to customize your Reading Room Guidelines before researchers register.
4. **Email Delivery:** Open **Site Settings → Email & Security**, configure PHP `mail()` or SMTP, and click **Send Test Email** to confirm delivery.
5. **Archive Map Inventory:** Open **Archive Management → Archive Map Manager** to add holdings or bulk-import your catalog via CSV.

---

## 3. Public & Researcher Workflow

### 3.1 Landing Page
Visitors arrive at a full-bleed hero page displaying the archive's open days, hours, required advance lead time, and contact information. When **Internal Use Only** mode is enabled in General Settings, public registration and booking buttons are replaced with a customizable notice and a **Staff Sign In** button.

![Landing Page](./screenshots/01_landing_page.png)

### 3.2 Archive Policies & Acknowledgement
Clicking **Begin Booking** presents the Reading Room Guidelines managed in *Site Settings → Policies*. Visitors must check the acknowledgement box before registering.

![Archive Policies](./screenshots/02_policies.png)

### 3.3 Researcher Dashboard
Once registered and signed in, researchers see all of their upcoming and past visit requests, real-time statuses, staff communication notes, and options to request modifications or cancel visits.

![Researcher Dashboard](./screenshots/03_researcher_dashboard.png)

### 3.4 Booking Request Form & Catalog Picker
Researchers pick an open date on the interactive calendar, select one or more available sessions, describe their research purpose, and search the Archive Map to attach specific boxes/folders to their pull request.

![Booking Request Form](./screenshots/04_booking_request.png)

---

## 4. Staff & Reading Room Operations

### 4.1 Admin Dashboard
The Staff Dashboard opens with **Today at the Desk** (today's confirmed visitor count, **Print Today's Pull List**, and **+ Walk-in / Phone Booking**), followed by key counts, the **Upcoming Schedule** for the next 5 open days, the **Processing To-Do** accession queue, and **Requests Awaiting Approval**.

![Admin Dashboard](./screenshots/05_admin_dashboard.png)

### 4.2 Today's Pull List (Grouped by Box)
Clicking **Print Today's Pull List** generates an archival-format retrieval sheet consolidating every box needed for today's confirmed visits — complete with **Containers to Pull**, **Itemized Request List** (with researcher & session), **Today's Reading Room Schedule**, and an optional **Missing Items Report** page.

![Today's Pull List](./screenshots/06_today_pull_list.png)

### 4.3 Calendar & Schedule
The monthly Calendar displays all confirmed sessions and closures at a glance and provides a personal iCal (`.ics`) subscription URL.

![Admin Calendar](./screenshots/07_admin_calendar.png)

### 4.4 Bookings & Requests Queue
Staff can filter, inspect, approve, deny, suggest alternative dates, cancel, or message researchers directly from the Bookings & Requests view.

![Bookings & Requests](./screenshots/08_admin_bookings.png)

---

## 5. Archive Collection Management

### 5.1 Archive Map Manager & Floating Page Slip
The Archive Map Manager provides instant live FTS5 search-as-you-type, Range/Shelf/Access filters (including **Restricted / Fragile**), inline Add/Edit/Delete, CSV import/export, and the floating **Active Page Slip** drawer on the right edge. Checking **Add to Page Slip** on any item adds it to the persistent slip for **Print / PDF**, **CSV** export, or **Bulk Move**.

![Archive Map Manager](./screenshots/09_archive_map_manager.png)

### 5.2 Printable Archive Pull List
Clicking **Print Pull List** from the Archive Map Manager (or **Print / PDF** from the Active Page Slip) produces a clean, box-grouped retrieval sheet with `RESTRICTED / DO NOT PAGE` warnings and staff sign-off lines.

![Printable Archive Pull List](./screenshots/10_archive_pull_list_print.png)

### 5.3 Accession Manager
Track incoming gifts, purchases, transfers, and deposits from intake through processing, with one-click handoffs to shelve items in the Archive Map or start a Finding Aid.

![Accession Manager](./screenshots/11_accession_manager.png)

### 5.4 Finding Aid Manager
Create and publish DACS-compliant collection finding aids with hierarchical series/file components linked directly to physical shelving containers.

![Finding Aid Manager](./screenshots/12_finding_aid_manager.png)

---

## 6. Configuration & Administration

### 6.1 General Site Settings
Customize Institution Identity & Branding (name, logo, address, phone, email, hero image), Access & Public Visibility (**Internal Use Only** mode, catalog visibility, restricted item filtering), Capacity & Booking Guardrails (max researchers per session for multi-table/multi-room reading rooms, lead time, max advance window, max items, max open requests, cancellation cutoff, open days, session times), and Archive Map / Print preferences.

![General Site Settings](./screenshots/13_settings_general.png)

### 6.2 Email & Security Settings
Configure PHP `mail()` or SMTP delivery, toggle individual booking notification events, verify delivery with **Send Test Email**, and enforce session timeout and password complexity policies.

![Email & Security Settings](./screenshots/14_settings_email.png)

---

## 7. Demo Credentials

> **Warning:** The demo seeder uses `password1` for evaluation convenience. Never expose a seeded demo instance as a production archive without resetting all credentials or starting fresh via `/install` and `/setup`.

### Demo Accounts (*Alderbrook Historical Archives*)
| Role | Email | Password |
| :--- | :--- | :--- |
| **Super Admin** | `admin@alderbrookhistory.org` | `password1` |
| **Admin Staff** | `archivist@alderbrookhistory.org` | `password1` |
| **View-Only Staff** | `desk@alderbrookhistory.org` | `password1` |
| **Researcher** | `elena.rostova@stateuniv.edu` | `password1` |
