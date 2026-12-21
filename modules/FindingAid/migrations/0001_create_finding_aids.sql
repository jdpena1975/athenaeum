CREATE TABLE IF NOT EXISTS finding_aids (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    identifier TEXT,
    title TEXT NOT NULL,
    creator TEXT,
    date_expression TEXT,
    extent TEXT,
    abstract TEXT,
    biographical_history TEXT,
    scope_content TEXT,
    arrangement TEXT,
    access_restrictions TEXT,
    use_restrictions TEXT,
    preferred_citation TEXT,
    repository_name TEXT,
    language_note TEXT,
    finding_aid_text TEXT,
    source_filename TEXT,
    ingest_status TEXT NOT NULL DEFAULT 'draft',
    created_by TEXT,
    updated_by TEXT,
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (created_by) REFERENCES profiles(id) ON DELETE SET NULL,
    FOREIGN KEY (updated_by) REFERENCES profiles(id) ON DELETE SET NULL
);

CREATE UNIQUE INDEX IF NOT EXISTS idx_finding_aids_identifier ON finding_aids(identifier) WHERE identifier IS NOT NULL AND identifier <> '';
CREATE INDEX IF NOT EXISTS idx_finding_aids_title ON finding_aids(title);
CREATE INDEX IF NOT EXISTS idx_finding_aids_status ON finding_aids(ingest_status);
CREATE INDEX IF NOT EXISTS idx_finding_aids_created_at ON finding_aids(created_at);

CREATE TRIGGER IF NOT EXISTS trg_finding_aids_updated_at
AFTER UPDATE ON finding_aids
FOR EACH ROW
BEGIN
    UPDATE finding_aids
    SET updated_at = CURRENT_TIMESTAMP
    WHERE id = NEW.id;
END;
