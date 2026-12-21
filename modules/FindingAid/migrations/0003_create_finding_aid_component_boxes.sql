CREATE TABLE IF NOT EXISTS finding_aid_component_boxes (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    finding_aid_component_id INTEGER NOT NULL,
    archive_record_id INTEGER,
    range_code TEXT,
    shelf_code TEXT,
    section_label TEXT,
    container_label TEXT,
    folder_label TEXT,
    note TEXT,
    sort_order INTEGER NOT NULL DEFAULT 0,
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (finding_aid_component_id) REFERENCES finding_aid_components(id) ON DELETE CASCADE
);

CREATE INDEX IF NOT EXISTS idx_finding_aid_component_boxes_component_id ON finding_aid_component_boxes(finding_aid_component_id);
CREATE INDEX IF NOT EXISTS idx_finding_aid_component_boxes_sort ON finding_aid_component_boxes(finding_aid_component_id, sort_order, id);
CREATE INDEX IF NOT EXISTS idx_finding_aid_component_boxes_archive_record_id ON finding_aid_component_boxes(archive_record_id);

CREATE TRIGGER IF NOT EXISTS trg_finding_aid_component_boxes_updated_at
AFTER UPDATE ON finding_aid_component_boxes
FOR EACH ROW
BEGIN
    UPDATE finding_aid_component_boxes
    SET updated_at = CURRENT_TIMESTAMP
    WHERE id = NEW.id;
END;

-- Backfill one legacy mapping row per component when new table is empty for that component.
INSERT INTO finding_aid_component_boxes (
    finding_aid_component_id,
    archive_record_id,
    range_code,
    shelf_code,
    section_label,
    container_label,
    folder_label,
    sort_order
)
SELECT
    c.id,
    c.archive_record_id,
    c.range_code,
    c.shelf_code,
    c.section_label,
    c.container_label,
    c.folder_label,
    0
FROM finding_aid_components c
WHERE (
    TRIM(COALESCE(c.range_code, '')) <> '' OR
    TRIM(COALESCE(c.shelf_code, '')) <> '' OR
    TRIM(COALESCE(c.section_label, '')) <> '' OR
    TRIM(COALESCE(c.container_label, '')) <> '' OR
    TRIM(COALESCE(c.folder_label, '')) <> '' OR
    COALESCE(c.archive_record_id, 0) > 0
)
AND NOT EXISTS (
    SELECT 1
    FROM finding_aid_component_boxes b
    WHERE b.finding_aid_component_id = c.id
);
