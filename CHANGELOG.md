# Changelog

All notable changes to the MHM Portable Booking system are documented here.

## [Unreleased]

### Added
- **Note History System**: Replace single-field notes with ticket-style note threads
  - Each note gets "tattooed" into the record with author, timestamp, and type
  - Three note types: `communication` (staff↔researcher), `internal` (staff-only), `researcher` (researcher adds)
  - Notes are append-only—immutable history
  - New `booking_notes` table with indexes for fast retrieval
- **Staff Communication Notes**: Use "Communication" notes to have visible two-way conversation with researchers
- **Staff Internal Notes**: Use "Internal" notes for private staff-only observations (hidden from researchers)
- **Researcher Notes**: Researchers can add their own notes to each booking for documentation
- New endpoints:
  - `GET /admin/bookings/notes/{id}` — retrieve staff notes (all types)
  - `POST /admin/bookings/notes/{id}` — staff adds communication or internal note
  - `GET /researcher/bookings/notes/{id}` — retrieve researcher's communication + own notes
  - `POST /researcher/bookings/notes/{id}` — researcher adds note

### Changed
- **Admin Booking Modal**: Replaced editable textarea with scrollable note thread + add form
  - Radio buttons to select note type (Communication/Internal)
  - Notes auto-load when modal opens (HTMX triggered)
  - New notes appear immediately in thread
- **Researcher Dashboard**: Replaced "Your Visit Notes" textarea with note history thread
  - Researchers see their own notes + staff communication notes
  - Internal notes are never visible to researchers
  - Notes auto-load on page load

### Removed
- Old single-field `archivist_notes` display (now shown as first note if exists)
- `researcher_notes` TEXT column from bookings table (use note history instead)
- `internal_notes` TEXT column from bookings table (use note history instead)

### Database
- New table `booking_notes` with columns:
  - `id` (INTEGER PRIMARY KEY)
  - `booking_id` (TEXT FK)
  - `content` (TEXT)
  - `note_type` ('communication' | 'internal' | 'researcher')
  - `author_id` (TEXT FK to profiles.id)
  - `author_name` (TEXT display name)
  - `created_at` (DATETIME)
- Indexes: `idx_booking_notes_booking`, `idx_booking_notes_created`
- Migrations auto-create table for existing databases

---

## Version History Template

### [X.Y.Z] - YYYY-MM-DD

#### Added
- New features

#### Changed
- Changes to existing functionality

#### Fixed
- Bug fixes

#### Removed
- Removed features

#### Security
- Security fixes/improvements
