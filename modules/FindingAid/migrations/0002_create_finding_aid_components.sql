CREATE TABLE IF NOT EXISTS finding_aid_components (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    finding_aid_id INTEGER NOT NULL,
    parent_component_id INTEGER,
    component_level TEXT NOT NULL DEFAULT 'series',
    component_code TEXT,
    title TEXT NOT NULL,
    date_expression TEXT,
    extent TEXT,
    scope_content TEXT,
    arrangement_note TEXT,

    -- Optional link to archive-map record (when known)
    archive_record_id INTEGER,

    -- Optional physical container/location mapping
    range_code TEXT,
    shelf_code TEXT,
    section_label TEXT,
    container_label TEXT,
    folder_label TEXT,

    sort_order INTEGER NOT NULL DEFAULT 0,
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME DEFAULT CURRENT_TIMESTAMP,

    FOREIGN KEY (finding_aid_id) REFERENCES finding_aids(id) ON DELETE CASCADE,
    FOREIGN KEY (parent_component_id) REFERENCES finding_aid_components(id) ON DELETE CASCADE
);

CREATE INDEX IF NOT EXISTS idx_finding_aid_components_finding_aid_id ON finding_aid_components(finding_aid_id);
CREATE INDEX IF NOT EXISTS idx_finding_aid_components_parent_id ON finding_aid_components(parent_component_id);
CREATE INDEX IF NOT EXISTS idx_finding_aid_components_level ON finding_aid_components(component_level);
CREATE INDEX IF NOT EXISTS idx_finding_aid_components_sort ON finding_aid_components(finding_aid_id, sort_order, id);
CREATE INDEX IF NOT EXISTS idx_finding_aid_components_archive_record_id ON finding_aid_components(archive_record_id);
CREATE INDEX IF NOT EXISTS idx_finding_aid_components_location ON finding_aid_components(range_code, shelf_code, section_label, container_label);

CREATE TRIGGER IF NOT EXISTS trg_finding_aid_components_updated_at
AFTER UPDATE ON finding_aid_components
FOR EACH ROW
BEGIN
    UPDATE finding_aid_components
    SET updated_at = CURRENT_TIMESTAMP
    WHERE id = NEW.id;
END;
