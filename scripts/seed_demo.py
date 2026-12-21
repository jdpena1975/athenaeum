import json
import os
import sqlite3
import subprocess
import uuid
from datetime import date, datetime, timedelta

BASE_DIR = os.path.dirname(os.path.dirname(os.path.abspath(__file__)))
PORTAL_DB = os.path.join(BASE_DIR, "data", "database.sqlite")
ARCHIVE_DB = os.path.join(BASE_DIR, "archive-map", "archive_inventory.db")

# Valid PHP password_hash('password1', PASSWORD_DEFAULT)
admin_hash = "$2y$10$51qvGRxoYxEuq4oMfahjB.cJ0HP8.7/Mphomq9XeZim2bW8GAVo8y"
user_hash = "$2y$10$51qvGRxoYxEuq4oMfahjB.cJ0HP8.7/Mphomq9XeZim2bW8GAVo8y"

today = date.today()
def iso_day(offset: int) -> str:
    return (today + timedelta(days=offset)).isoformat()

# ══════════════════════════════════════════════════════════════════════
# 1. WIPE & SEED PORTAL DATABASE (database.sqlite)
# ══════════════════════════════════════════════════════════════════════
conn = sqlite3.connect(PORTAL_DB)
cur = conn.cursor()
cur.execute("PRAGMA foreign_keys = OFF;")

for tbl in [
    "booking_notes", "booking_slots", "bookings", "closures",
    "finding_aid_component_boxes", "finding_aid_components", "finding_aids",
    "accessions", "audit_log", "notification_log", "login_attempts",
    "profiles", "site_settings"
]:
    try:
        cur.execute(f"DELETE FROM {tbl}")
    except sqlite3.OperationalError:
        pass

# Site Settings (Alderbrook Historical Archives)
slots_json = json.dumps([
    {"id": "A", "label": "Morning Session", "time": "9:00 AM - 12:00 PM"},
    {"id": "B", "label": "Afternoon Session", "time": "1:00 PM - 4:30 PM"},
])

policies_html = """<h2>Reading Room Guidelines &amp; Research Policies</h2>
<p>Welcome to the <strong>Alderbrook Historical Archives</strong>. To preserve our unique collections for future generations, all researchers agree to the following reading room standards:</p>
<ul>
  <li><strong>Appointments Required:</strong> Research sessions must be requested in advance so staff can retrieve materials from climate-controlled vaults.</li>
  <li><strong>Personal Belongings:</strong> Coats, backpacks, briefcases, food, and beverages must be stored in the lockers outside the Reading Room.</li>
  <li><strong>Permitted Tools:</strong> Pencils, laptops, tablets, and cameras (flash disabled) are welcome. Ink pens and highlighters are not permitted near archival holdings.</li>
  <li><strong>Handling Materials:</strong> Keep folders flat on the table and maintain original folder order. Cotton or nitrile gloves will be provided for photographic materials.</li>
  <li><strong>Restricted / Fragile Items:</strong> Items marked <em>RESTRICTED / DO NOT PAGE</em> require archivist review and may have digital surrogates provided instead of originals.</li>
</ul>"""

settings = {
    "site_title": "Alderbrook Historical Archives",
    "site_logo_url": "",
    "institution_address": "142 Heritage Square, Suite 210, Alderbrook, TX 78501",
    "institution_phone": "(555) 234-8910",
    "institution_email": "archives@alderbrookhistory.org",
    "hero_title": "Explore Our Living History",
    "hero_description": "Schedule a dedicated reading room session to examine regional manuscripts, historic maps, municipal records, and photographic collections.",
    "hero_image_url": "https://images.unsplash.com/photo-1507842217343-583bb7270b66?auto=format&fit=crop&q=80&w=2000",
    "lead_time_days": "3",
    "lead_time_hours": "72",
    "max_advance_days": "90",
    "operating_hours": "9:00 AM - 4:30 PM",
    "max_researchers_per_slot": "2",
    "daily_capacity": "2",
    "max_materials_per_booking": "20",
    "max_open_bookings_per_researcher": "5",
    "cancel_cutoff_hours": "24",
    "internal_use_only": "0",
    "internal_use_notice": "Public online booking is currently paused. Please contact the archives directly to schedule a research visit.",
    "public_catalog_enabled": "1",
    "public_hide_restricted": "0",
    "default_building_code": "MAIN",
    "default_room_code": "VAULT-1",
    "print_include_missing_report": "1",
    "print_footer_note": "Return completed pull list to Reading Room Desk. Cotton gloves required for all photographic holdings.",
    "policy_version": "1",
    "archive_policies_html": policies_html,
    "booking_slots_json": slots_json,
    "open_days": json.dumps([1, 2, 3, 4, 5]),
    "timezone": "America/Chicago",
    "session_timeout_minutes": "120",
    "password_min_length": "8",
    "password_require_uppercase": "1",
    "password_require_lowercase": "1",
    "password_require_number": "1",
    "password_require_symbol": "0",
    "email_from": "archives@alderbrookhistory.org",
    "email_from_name": "Alderbrook Historical Archives",
    "email_admin": "admin@alderbrookhistory.org",
    "email_method": "php_mail",
    "smtp_host": "",
    "smtp_port": "587",
    "smtp_user": "",
    "smtp_password": "",
    "smtp_encryption": "tls",
    "notify_booking_submitted": "1",
    "notify_admin_new_booking": "1",
    "notify_booking_approved": "1",
    "notify_booking_denied": "1",
    "notify_booking_suggested": "1",
    "notify_booking_cancelled": "1",
    "notify_booking_reschedule": "1",
    "sample_data_loaded": "0",
}

for k, v in settings.items():
    cur.execute("INSERT INTO site_settings (key, value) VALUES (?, ?)", (k, v))

# Profiles: Staff + Researchers
now_str = datetime.now().strftime("%Y-%m-%d %H:%M:%S")
staff_admin_id = uuid.uuid4().hex
archivist_id = uuid.uuid4().hex
desk_id = uuid.uuid4().hex

r1_id = uuid.uuid4().hex
r2_id = uuid.uuid4().hex
r3_id = uuid.uuid4().hex
r4_id = uuid.uuid4().hex
r5_id = uuid.uuid4().hex

profiles = [
    (staff_admin_id, "admin@alderbrookhistory.org", admin_hash, "Ms.", "Clara", "Vance", "(555) 234-8911", "Alderbrook Historical Archives", "super_admin", now_str, 1, uuid.uuid4().hex),
    (archivist_id, "archivist@alderbrookhistory.org", admin_hash, "Mr.", "Marcus", "Holloway", "(555) 234-8912", "Alderbrook Historical Archives", "staff_admin", now_str, 1, uuid.uuid4().hex),
    (desk_id, "desk@alderbrookhistory.org", admin_hash, "Ms.", "Hannah", "Brooks", "(555) 234-8913", "Alderbrook Historical Archives", "staff_view", now_str, 1, uuid.uuid4().hex),
    (r1_id, "elena.rostova@stateuniv.edu", user_hash, "Dr.", "Elena", "Rostova", "(555) 401-2219", "State University History Dept.", "researcher", now_str, 1, None),
    (r2_id, "j.whitaker@genealogyguild.org", user_hash, "Mr.", "James", "Whitaker", "(555) 488-7731", "Valley Genealogy Guild", "researcher", now_str, 1, None),
    (r3_id, "sofia.mendoza@regionalpress.com", user_hash, "Ms.", "Sofia", "Mendoza", "(555) 612-0944", "Regional Heritage Press", "researcher", now_str, 1, None),
    (r4_id, "d.okafor@architecturaltrust.org", user_hash, "Mr.", "David", "Okafor", "(555) 720-3381", "Historic Preservation Trust", "researcher", now_str, 1, None),
    (r5_id, "linnea.berg@independent.org", user_hash, "", "Linnea", "Berg", "(555) 904-1162", "Independent Researcher", "researcher", now_str, 1, None),
]

for p in profiles:
    cur.execute(
        """INSERT INTO profiles
           (id, email, password_hash, name_prefix, first_name, last_name, phone, affiliation, role, policies_accepted_at, policies_agreed_version, ical_token, created_at)
           VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)""",
        (*p, now_str)
    )

# Bookings & Slots
def add_booking(uid, prefix, fn, ln, email, phone, aff, purpose, materials, status, dates_slots, notes=None, created_offset=-3):
    bid = uuid.uuid4().hex
    created_at = (datetime.now() + timedelta(days=created_offset)).strftime("%Y-%m-%d %H:%M:%S")
    actioned_at = created_at if status != "PENDING" else None
    actioned_by = staff_admin_id if status != "PENDING" else None
    actioned_by_name = "Clara Vance" if status != "PENDING" else None
    cur.execute(
        """INSERT INTO bookings
           (id, user_id, name_prefix, first_name, last_name, email, phone, affiliation, research_purpose, specific_materials, status, actioned_at, actioned_by, actioned_by_name, created_at)
           VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)""",
        (bid, uid, prefix, fn, ln, email, phone, aff, purpose, materials, status, actioned_at, actioned_by, actioned_by_name, created_at)
    )
    for d, sl in dates_slots:
        cur.execute("INSERT INTO booking_slots (booking_id, booking_date, slot) VALUES (?, ?, ?)", (bid, d, sl))
    for n_text, n_type, n_author in (notes or []):
        cur.execute(
            "INSERT INTO booking_notes (booking_id, content, note_type, author_name, is_internal, created_at) VALUES (?, ?, ?, ?, ?, ?)",
            (bid, n_text, n_type, n_author, 1 if n_type == "internal" else 0, created_at)
        )
    return bid

# Today's APPROVED visits (for Today at the Desk + Today's Pull List)
add_booking(
    r1_id, "Dr.", "Elena", "Rostova", "elena.rostova@stateuniv.edu", "(555) 401-2219", "State University History Dept.",
    "Tracing 1920s municipal irrigation district bonds and early canal engineering correspondence.",
    "[A:1 | MSS-01 | 1924.001] Alderbrook Irrigation District Ledger (1921-1928)\n[A:1 | MSS-01 | 1924.004] Chief Engineer Correspondence on Canal Lock Repairs\n[B:1 | MAP-01 | 1919.012] Blueprint of Main Canal Intake & Pumping Station",
    "APPROVED", [(iso_day(0), "A")],
    notes=[("Approved for Table 1. Pull MSS-01 and MAP-01 before 8:45 AM.", "internal", "Clara Vance"),
           ("Your visit is confirmed for the Morning Session. Please bring photo ID.", "communication", "Clara Vance")],
    created_offset=-6
)
add_booking(
    r4_id, "Mr.", "David", "Okafor", "d.okafor@architecturaltrust.org", "(555) 720-3381", "Historic Preservation Trust",
    "Documenting 1914 County Courthouse facade renovations and exterior brickwork specifications.",
    "[B:1 | MAP-01 | 1914.003] County Courthouse Elevation Drawings (Sheets 1-6)\n[C:1 | PHO-01 | 1915.022] Courthouse Dedication Glass-Plate Print Set",
    "APPROVED", [(iso_day(0), "B")],
    notes=[("Cotton gloves required for PHO-01 prints.", "internal", "Marcus Holloway")],
    created_offset=-5
)

# Upcoming APPROVED visits (next few days)
add_booking(
    r2_id, "Mr.", "James", "Whitaker", "j.whitaker@genealogyguild.org", "(555) 488-7731", "Valley Genealogy Guild",
    "Researching 1890-1915 homestead land patents and county probate dockets for the Whitaker family.",
    "[A:2 | MSS-03 | 1898.011] County Probate Index & Estate Packets (S-Z)\n[D:1 | CIV-01 | 1902.005] Original Homestead Patent Register Vol. 2",
    "APPROVED", [(iso_day(1), "A"), (iso_day(1), "B")],
    created_offset=-7
)
add_booking(
    r3_id, "Ms.", "Sofia", "Mendoza", "sofia.mendoza@regionalpress.com", "(555) 612-0944", "Regional Heritage Press",
    "Feature article on the 1933 Citrus Cooperative strike and historic downtown storefronts.",
    "[C:1 | PHO-02 | 1933.018] Main Street Parade & Storefront Photographs\n[A:1 | MSS-02 | 1933.007] Citrus Growers Cooperative Minutes (1930-1936)",
    "APPROVED", [(iso_day(2), "A")],
    created_offset=-4
)
add_booking(
    r5_id, "", "Linnea", "Berg", "linnea.berg@independent.org", "(555) 904-1162", "Independent Researcher",
    "Oral history transcripts regarding rural one-room schoolhouses in Alderbrook County.",
    "[D:1 | AV-01 | 1978.002] Oral History Transcripts: County Schoolteachers (1920-1950)",
    "APPROVED", [(iso_day(3), "B")],
    created_offset=-3
)

# Upcoming PENDING requests (populates Requests Awaiting Approval)
add_booking(
    r1_id, "Dr.", "Elena", "Rostova", "elena.rostova@stateuniv.edu", "(555) 401-2219", "State University History Dept.",
    "Follow-up review of railroad right-of-way deeds and 1928 flood damage assessments.",
    "[B:2 | MAP-02 | 1927.009] Southern Branch Railroad Right-of-Way Plat Book\n[A:2 | MSS-04 | 1928.015] Municipal Flood Relief Committee Files",
    "PENDING", [(iso_day(7), "A")],
    created_offset=-2
)
add_booking(
    r3_id, "Ms.", "Sofia", "Mendoza", "sofia.mendoza@regionalpress.com", "(555) 612-0944", "Regional Heritage Press",
    "Checking historic theater playbills and local newspaper clippings from the 1940s.",
    "[C:1 | PHO-02 | 1942.031] Lyric Theater Programs & Promotional Stills",
    "PENDING", [(iso_day(9), "B")],
    created_offset=-1
)
add_booking(
    r4_id, "Mr.", "David", "Okafor", "d.okafor@architecturaltrust.org", "(555) 720-3381", "Historic Preservation Trust",
    "Examining Sanborn Fire Insurance map overlays for the Old Depot District.",
    "[B:2 | OVS-01 | 1922.001] Sanborn Fire Insurance Map Sheets — Alderbrook [RESTRICTED / DO NOT PAGE]",
    "PENDING", [(iso_day(11), "A")],
    notes=[("Researcher requested a restricted fragile folio — verify high-res digital scan availability.", "internal", "System")],
    created_offset=-1
)

# SUGGESTED & HISTORICAL
add_booking(
    r2_id, "Mr.", "James", "Whitaker", "j.whitaker@genealogyguild.org", "(555) 488-7731", "Valley Genealogy Guild",
    "Reviewing early cemetery burial ledgers and church baptismal registers.",
    "[D:1 | CIV-02 | 1894.008] Oak Lawn Cemetery Sexton Ledger (1890-1925)",
    "SUGGESTED", [(iso_day(14), "A")],
    notes=[("Suggested moving to the Afternoon Session due to morning group tour.", "communication", "Clara Vance")],
    created_offset=-4
)
add_booking(
    r5_id, "", "Linnea", "Berg", "linnea.berg@independent.org", "(555) 904-1162", "Independent Researcher",
    "Completed consultation on early women's civic club scrapbooks.",
    "[A:2 | MSS-04 | 1936.019] Alderbrook Women's Civic League Scrapbook Vol. 1",
    "HISTORICAL", [(iso_day(-10), "A")],
    created_offset=-20
)

# Closures
closures = [
    (iso_day(4), None, "Winter Holiday Closure", "Holiday", 0),
    (iso_day(8), "B", "Reading Room HVAC Maintenance", "Maintenance", 0),
    (iso_day(12), None, "Annual Vault Inventory Audit", "Staff Only", 1),
]
for c_date, c_slot, c_reason, c_label, c_staff in closures:
    cur.execute(
        "INSERT INTO closures (closure_date, slot, reason, label, staff_only) VALUES (?, ?, ?, ?, ?)",
        (c_date, c_slot, c_reason, c_label, c_staff)
    )

# Finding Aids (3 DACS collections)
fa_records = [
    (
        "MS-001", "Alderbrook Irrigation & Canal Company Records", "Alderbrook Irrigation & Canal Company",
        "1912–1948", "4.5 linear feet (4 boxes, 2 map folders)",
        "Ledgers, engineering correspondence, canal blueprints, and water-rights agreements documenting early agricultural development.",
        "Founded in 1912, the Alderbrook Irrigation & Canal Company constructed 42 miles of gravity-fed canals across the valley.",
        "Organized into three series: Administrative Ledgers, Engineering Correspondence, and Blueprints & Surveys.",
        "Arranged chronologically within each series.", "Open for research; oversized blueprints require flat-table handling.",
        "Standard copyright and reproduction policies apply.",
        "Alderbrook Irrigation & Canal Company Records (MS-001), Alderbrook Historical Archives.",
        "Alderbrook Historical Archives", "Materials are in English.", "published"
    ),
    (
        "MS-002", "Alderbrook County Municipal & Civic Collection", "City of Alderbrook / County Clerk",
        "1890–1965", "6.0 linear feet (5 boxes)",
        "Probate indexes, homestead patent registers, cemetery sexton ledgers, and flood relief committee records.",
        "Transferred from the County Clerk's annex in 1984 to ensure long-term preservation.",
        "Includes bound municipal volumes and loose committee folders.",
        "Arranged by municipal office and volume number.", "Open for research.",
        "Public domain government records.",
        "Alderbrook County Municipal & Civic Collection (MS-002), Alderbrook Historical Archives.",
        "Alderbrook Historical Archives", "Materials are in English and Spanish.", "published"
    ),
    (
        "PH-001", "Valley Historic Photograph & Studio Negative Collection", "Various Regional Photographers",
        "1905–1972", "3.0 linear feet (3 boxes)",
        "Silver gelatin prints, glass-plate negatives, downtown streetscapes, civic parades, and historic architecture.",
        "Assembled from local studio donations and community preservation drives.",
        "Includes prints, contact sheets, and studio glass plates.",
        "Arranged topically by neighborhood and civic event.", "Glass-plate negatives are restricted; reference prints available.",
        "Credit line required for publication.",
        "Valley Historic Photograph Collection (PH-001), Alderbrook Historical Archives.",
        "Alderbrook Historical Archives", "English captions.", "draft"
    ),
]
fa_ids = []
for fa in fa_records:
    cur.execute(
        """INSERT INTO finding_aids
           (identifier, title, creator, date_expression, extent, abstract, biographical_history, scope_content,
            arrangement, access_restrictions, use_restrictions, preferred_citation, repository_name, language_note,
            ingest_status, created_by, updated_by)
           VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)""",
        (*fa, staff_admin_id, staff_admin_id)
    )
    fa_ids.append(cur.lastrowid)

# Finding Aid Components
cur.execute(
    """INSERT INTO finding_aid_components (finding_aid_id, component_level, component_code, title, date_expression, extent, range_code, shelf_code, container_label, sort_order)
       VALUES (?, 'series', 'Series 1', 'Administrative Ledgers & Minutes', '1912-1936', '2 boxes', 'A', 'A:1', 'MSS-01', 1)""",
    (fa_ids[0],)
)
cur.execute(
    """INSERT INTO finding_aid_components (finding_aid_id, component_level, component_code, title, date_expression, extent, range_code, shelf_code, container_label, sort_order)
       VALUES (?, 'series', 'Series 2', 'Canal Blueprints & Land Surveys', '1914-1929', '2 map folders', 'B', 'B:1', 'MAP-01', 2)""",
    (fa_ids[0],)
)
cur.execute(
    """INSERT INTO finding_aid_components (finding_aid_id, component_level, component_code, title, date_expression, extent, range_code, shelf_code, container_label, sort_order)
       VALUES (?, 'series', 'Series 1', 'Homestead & Probate Registers', '1890-1925', '3 boxes', 'D', 'D:1', 'CIV-01', 1)""",
    (fa_ids[1],)
)

# Accessions (6 records: 2 unprocessed, 2 in_progress, 2 processed)
accessions = [
    ("2026-001", "Hargrove Family Farm Diaries & Account Books", iso_day(-12), "gift", "Margaret Hargrove", "mhargrove@example.org", "Three handwritten farm ledgers and correspondence from 1918-1942.", "1.2 linear feet (1 box)", "1918-1942", "None", "unprocessed", "Awaiting initial folder inventory and rehousing.", None),
    ("2026-002", "Alderbrook Volunteer Fire Dept. Logbooks", iso_day(-5), "transfer", "City of Alderbrook Fire Dept.", "chief@alderbrook.gov", "Station call logbooks and apparatus maintenance records.", "2.5 linear feet (2 boxes)", "1935-1978", "None", "unprocessed", "Stored on intake staging cart.", None),
    ("2025-014", "Main Street Merchants Association Records", iso_day(-45), "gift", "Chamber of Commerce", "director@alderbrookchamber.org", "Board minutes, festival flyers, and merchant directories.", "3.0 linear feet (3 boxes)", "1946-1989", "None", "in_progress", "Rehousing into acid-free folders; 60% complete.", None),
    ("2025-011", "Serrano Studio Glass-Plate Negatives", iso_day(-70), "purchase", "Serrano Estate", "estate@example.org", "140 studio portrait and storefront glass negatives.", "2.0 linear feet (2 boxes)", "1911-1929", "Fragile — restricted pending digitization", "in_progress", "Digitization in progress.", fa_ids[2]),
    ("2024-009", "Alderbrook Irrigation & Canal Company Addendum", iso_day(-180), "gift", "Water District #4", "records@wd4.org", "Supplemental engineering maps and pump station drawings.", "1.5 linear feet (1 box)", "1919-1932", "None", "processed", "Integrated into MS-001.", fa_ids[0]),
    ("2024-003", "County Clerk Historic Registers Transfer", iso_day(-240), "transfer", "Alderbrook County Clerk", "clerk@alderbrookcounty.gov", "Bound probate indexes and cemetery ledgers.", "4.0 linear feet (3 boxes)", "1890-1925", "None", "processed", "Cataloged in MS-002 and shelved in Range D.", fa_ids[1]),
]
for acc in accessions:
    cur.execute(
        """INSERT INTO accessions
           (accession_number, title, acquisition_date, acquisition_type, source_name, source_contact,
            description, extent, date_range, access_restrictions, processing_status, processing_notes,
            finding_aid_id, created_by, updated_by)
           VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)""",
        (*acc, staff_admin_id, staff_admin_id)
    )

# Audit Log
audit_rows = [
    (staff_admin_id, "Clara Vance", "settings_general_change", "site_settings", None, "Configured Alderbrook Historical Archives portal settings"),
    (staff_admin_id, "Clara Vance", "booking_approved", "booking", None, "Approved Morning Session for Dr. Elena Rostova"),
    (archivist_id, "Marcus Holloway", "accession_created", "accession", "2026-002", "Logged transfer from Alderbrook Volunteer Fire Dept."),
    (archivist_id, "Marcus Holloway", "finding_aid_published", "finding_aid", "MS-001", "Published DACS finding aid for Irrigation & Canal Company Records"),
]
for a in audit_rows:
    cur.execute(
        "INSERT INTO audit_log (actor_id, actor_name, action, target_type, target_id, detail, created_at) VALUES (?, ?, ?, ?, ?, ?, ?)",
        (*a, now_str)
    )

conn.commit()
conn.close()

# ══════════════════════════════════════════════════════════════════════
# 2. WIPE & SEED ARCHIVE MAP DATABASE (archive_inventory.db)
# ══════════════════════════════════════════════════════════════════════
aconn = sqlite3.connect(ARCHIVE_DB)
acur = aconn.cursor()
acur.execute("PRAGMA foreign_keys = OFF;")

for tbl in ["records", "archive_containers", "archive_shelves", "archive_ranges", "archive_rooms", "archive_buildings", "sources"]:
    try:
        acur.execute(f"DELETE FROM {tbl}")
    except sqlite3.OperationalError:
        pass

acur.execute("INSERT INTO sources (id, source_path, sha256, line_count) VALUES (1, 'alderbrook_demo_catalog.csv', 'demo-seed-2026', 42)")
acur.execute("INSERT INTO archive_buildings (id, code, name) VALUES (1, 'MAIN', 'Main Heritage Building')")
acur.execute("INSERT INTO archive_rooms (id, building_id, code, name) VALUES (1, 1, 'VAULT-1', 'Climate-Controlled Vault 104')")

ranges = [
    (1, 1, 1, "A", "Range A — Manuscripts & Ledgers"),
    (2, 1, 1, "B", "Range B — Maps & Oversized Drawings"),
    (3, 1, 1, "C", "Range C — Photographic Holdings"),
    (4, 1, 1, "D", "Range D — Municipal & Audio-Visual"),
]
for rid, bid, rmid, code, name in ranges:
    acur.execute("INSERT INTO archive_ranges (id, building_id, room_id, code, name) VALUES (?, ?, ?, ?, ?)", (rid, bid, rmid, code, name))

shelves = [
    (1, 1, "A:1", "Shelf A:1", "A", "A:1"),
    (2, 1, "A:2", "Shelf A:2", "A", "A:2"),
    (3, 2, "B:1", "Shelf B:1", "B", "B:1"),
    (4, 2, "B:2", "Shelf B:2", "B", "B:2"),
    (5, 3, "C:1", "Shelf C:1", "C", "C:1"),
    (6, 4, "D:1", "Shelf D:1", "D", "D:1"),
]
shelf_id_map = {}
for sid, rid, code, name, lr, ls in shelves:
    acur.execute(
        "INSERT INTO archive_shelves (id, range_id, code, name, legacy_range_code, legacy_shelf_code) VALUES (?, ?, ?, ?, ?, ?)",
        (sid, rid, code, name, lr, ls)
    )
    shelf_id_map[code] = sid

demo_items = [
    # Range A — Manuscripts
    ("A", "A:1", "MSS-01", "Alderbrook Irrigation & Canal Co.", "1924.001", "Alderbrook Irrigation District Ledger (1921–1928)", "Bound financial ledger recording canal assessments and bond repayments.", 0),
    ("A", "A:1", "MSS-01", "Alderbrook Irrigation & Canal Co.", "1924.002", "Board of Directors Minute Book Vol. 1 (1912–1922)", "Handwritten corporate minutes and original charter bylaws.", 0),
    ("A", "A:1", "MSS-01", "Alderbrook Irrigation & Canal Co.", "1924.003", "Water Rights & Ditch Agreements (A–M)", "Signed landowner easements along Main Canal Lateral 3.", 0),
    ("A", "A:1", "MSS-01", "Alderbrook Irrigation & Canal Co.", "1924.004", "Chief Engineer Correspondence on Canal Lock Repairs", "Typed letters and telegrams regarding floodgate reinforcement.", 0),
    ("A", "A:1", "MSS-02", "Citrus Growers Cooperative", "1933.007", "Citrus Growers Cooperative Minutes (1930–1936)", "Packing house committee notes and shipping manifests.", 0),
    ("A", "A:1", "MSS-02", "Citrus Growers Cooperative", "1933.008", "Packing Shed Payroll & Seasonal Labor Rosters", "Weekly wage sheets from the 1932–1934 harvest seasons.", 0),
    ("A", "A:1", "MSS-02", "Citrus Growers Cooperative", "1934.010", "Crate Label Proofs & Lithograph Samples", "Full-color promotional citrus crate labels printed in San Antonio.", 0),
    ("A", "A:2", "MSS-03", "County Probate & Estates", "1898.011", "County Probate Index & Estate Packets (S–Z)", "Indexed estate inventories and land transfer affidavits.", 0),
    ("A", "A:2", "MSS-03", "County Probate & Estates", "1904.014", "Pioneer Merchant Account Books — J.H. Caldwell Store", "General merchandise credit ledgers, 1899–1906.", 0),
    ("A", "A:2", "MSS-04", "Civic & Relief Committees", "1928.015", "Municipal Flood Relief Committee Files", "Damage surveys, Red Cross correspondence, and aid disbursement lists.", 0),
    ("A", "A:2", "MSS-04", "Civic & Relief Committees", "1936.019", "Alderbrook Women's Civic League Scrapbook Vol. 1", "Clippings, library fundraising drives, and park beautification programs.", 0),
    ("A", "A:2", "MSS-04", "Civic & Relief Committees", "1918.006", "County Flu Epidemic Emergency Board Minutes", "Fragile tissue-paper carbon copies; handle with extreme care.", 1),

    # Range B — Maps & Architectural Drawings
    ("B", "B:1", "MAP-01", "Architectural & Engineering Drawings", "1914.003", "County Courthouse Elevation Drawings (Sheets 1–6)", "Linen-backed ink architectural elevations by J.W. Bellamy.", 0),
    ("B", "B:1", "MAP-01", "Architectural & Engineering Drawings", "1919.012", "Blueprint of Main Canal Intake & Pumping Station", "Cyanotype blueprint showing steam pump house and river intake.", 0),
    ("B", "B:1", "MAP-01", "Architectural & Engineering Drawings", "1921.005", "Alderbrook High School Original Floor Plans", "Three blueprint sheets for the 1921 brick schoolhouse.", 0),
    ("B", "B:1", "MAP-01", "Architectural & Engineering Drawings", "1926.018", "Municipal Water Tower Structural Specifications", "Steel truss drawings and foundation soil boring notes.", 0),
    ("B", "B:2", "MAP-02", "Railroad & Plat Books", "1927.009", "Southern Branch Railroad Right-of-Way Plat Book", "Surveyed track alignments, depot spurs, and grade crossings.", 0),
    ("B", "B:2", "MAP-02", "Railroad & Plat Books", "1916.004", "Original Townsite Subdivision Plat — Alderbrook", "Lot and block survey of downtown commercial district.", 0),
    ("B", "B:2", "OVS-01", "Sanborn Fire Insurance Maps", "1922.001", "Sanborn Fire Insurance Map Sheets — Alderbrook (1922)", "Oversized brittle sheets — use digital surrogate unless archivist approves.", 1),
    ("B", "B:2", "OVS-01", "Sanborn Fire Insurance Maps", "1931.002", "Sanborn Fire Insurance Map Sheets — Alderbrook (1931)", "Hand-colored building footprint maps showing brick/frame construction.", 1),

    # Range C — Photographic Holdings
    ("C", "C:1", "PHO-01", "Historic Civic Photographs", "1915.022", "Courthouse Dedication Glass-Plate Print Set", "14 archival silver gelatin prints made from original studio plates.", 0),
    ("C", "C:1", "PHO-01", "Historic Civic Photographs", "1919.030", "WWI Welcome Home Parade on Heritage Square", "Panoramic photograph of returning soldiers and marching band.", 0),
    ("C", "C:1", "PHO-01", "Historic Civic Photographs", "1911.004", "Serrano Studio Original Glass-Plate Negatives (Tray 1)", "DO NOT PAGE — fragile emulsion; request digital scan from Box PHO-01.", 1),
    ("C", "C:1", "PHO-02", "Downtown & Commercial Views", "1933.018", "Main Street Parade & Storefront Photographs", "28 prints documenting downtown hardware, pharmacy, and café facades.", 0),
    ("C", "C:1", "PHO-02", "Downtown & Commercial Views", "1942.031", "Lyric Theater Programs & Promotional Stills", "Playbills, lobby cards, and WWII war-bond rally photos.", 0),
    ("C", "C:1", "PHO-02", "Downtown & Commercial Views", "1954.012", "Aerial Survey Photographs of Alderbrook Valley", "High-altitude black-and-white agricultural survey prints.", 0),

    # Range D — Municipal & Audio-Visual
    ("D", "D:1", "CIV-01", "Municipal Land & Tax Registers", "1902.005", "Original Homestead Patent Register Vol. 2", "County land grant recordings with metes-and-bounds descriptions.", 0),
    ("D", "D:1", "CIV-01", "Municipal Land & Tax Registers", "1910.009", "City Tax Assessment Roll (1910–1915)", "Property valuations by lot, owner name, and improvements.", 0),
    ("D", "D:1", "CIV-02", "Cemetery & Vital Registers", "1894.008", "Oak Lawn Cemetery Sexton Ledger (1890–1925)", "Chronological burial register with plot numbers and lot owners.", 0),
    ("D", "D:1", "CIV-02", "Cemetery & Vital Registers", "1889.001", "County Register of Brands & Livestock Marks", "Leather-bound register with hand-drawn ranch brands — brittle spine.", 1),
    ("D", "D:1", "AV-01", "Oral History Collection", "1978.002", "Oral History Transcripts: County Schoolteachers (1920–1950)", "Bound verbatim transcripts of 18 interviews with retired educators.", 0),
    ("D", "D:1", "AV-01", "Oral History Collection", "1981.007", "Oral History Transcripts: Railroad & Packinghouse Workers", "Interviews covering 1920s–1950s valley commerce and labor.", 0),
]

container_map = {}
cid_seq = 1
for idx, (rng, shf, cont, coll, ref, title, desc, restr) in enumerate(demo_items, start=1):
    sid = shelf_id_map[shf]
    ckey = (sid, cont, coll)
    if ckey not in container_map:
        acur.execute(
            "INSERT INTO archive_containers (id, shelf_id, container_identifier, collection_name, display_label) VALUES (?, ?, ?, ?, ?)",
            (cid_seq, sid, cont, coll, f"{cont} - {coll}")
        )
        container_map[ckey] = cid_seq
        cid_seq += 1
    cref_id = container_map[ckey]
    loc_path = f"MAIN > VAULT-1 > {rng} > {shf} > {cont}"
    raw_text = f"{ref} {title} {desc} {coll} {cont} {shf} {rng}"
    sort_key = f"{rng}|{shf}|{cont}|{idx:04d}"
    acur.execute(
        """INSERT INTO records
           (id, source_id, record_type, reference_code, item_title, description,
            range_code, shelf_code, container_id, collection, location_path, raw_text,
            source_path, start_line, end_line, sort_key, building_id, room_id, shelf_id, container_ref_id, restricted)
           VALUES (?, 1, 'item', ?, ?, ?, ?, ?, ?, ?, ?, ?, 'alderbrook_demo_catalog.csv', ?, ?, ?, 1, 1, ?, ?, ?)""",
        (idx, ref, title, desc, rng, shf, cont, coll, loc_path, raw_text, idx, idx, sort_key, sid, cref_id, restr)
    )

# Rebuild FTS5 index
acur.execute("INSERT INTO records_fts(records_fts) VALUES('rebuild')")
acur.execute("PRAGMA user_version = 2")
aconn.commit()
aconn.close()

print("Demo seed complete: Alderbrook Historical Archives")
print(f"Portal DB: {PORTAL_DB} (8 profiles, 10 bookings, 3 closures, 6 accessions, 3 finding aids)")
print(f"Archive DB: {ARCHIVE_DB} ({len(demo_items)} items, {sum(x[7] for x in demo_items)} restricted)")
