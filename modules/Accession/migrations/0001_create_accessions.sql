CREATE TABLE IF NOT EXISTS accessions (
    id INTEGER PRIMARY KEY AUTOINCREMENT,

    -- Identification
    accession_number TEXT NOT NULL,           -- e.g. "2024-001"
    title TEXT NOT NULL,

    -- Provenance
    acquisition_date TEXT,                    -- ISO date: YYYY-MM-DD
    acquisition_type TEXT NOT NULL DEFAULT 'gift',
    -- gift | purchase | transfer | deposit | bequest | other
    source_name TEXT,                         -- donor / seller / transferring institution
    source_contact TEXT,                      -- free-text contact info

    -- Description
    description TEXT,
    extent TEXT,                              -- e.g. "3 linear feet, 2 boxes"
    date_range TEXT,                          -- e.g. "1920–1985"

    -- Access & Processing
    access_restrictions TEXT,
    processing_status TEXT NOT NULL DEFAULT 'unprocessed',
    -- unprocessed | in_progress | processed | closed
    processing_notes TEXT,

    -- Optional links
    finding_aid_id INTEGER,                   -- link to finding_aids.id once processed

    -- Audit
    created_by TEXT,
    updated_by TEXT,
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME DEFAULT CURRENT_TIMESTAMP,

    FOREIGN KEY (finding_aid_id) REFERENCES finding_aids(id) ON DELETE SET NULL,
    FOREIGN KEY (created_by) REFERENCES profiles(id) ON DELETE SET NULL,
    FOREIGN KEY (updated_by) REFERENCES profiles(id) ON DELETE SET NULL
);

CREATE UNIQUE INDEX IF NOT EXISTS idx_accessions_number ON accessions(accession_number);
CREATE INDEX IF NOT EXISTS idx_accessions_status ON accessions(processing_status);
CREATE INDEX IF NOT EXISTS idx_accessions_date ON accessions(acquisition_date);
CREATE INDEX IF NOT EXISTS idx_accessions_finding_aid ON accessions(finding_aid_id);

CREATE TRIGGER IF NOT EXISTS trg_accessions_updated_at
AFTER UPDATE ON accessions
FOR EACH ROW
BEGIN
    UPDATE accessions SET updated_at = CURRENT_TIMESTAMP WHERE id = NEW.id;
END;
