<?php
declare(strict_types=1);

/**
 * DACS (Describing Archives: A Content Standard) XML Export Functions
 * Generates ISO 8601 compliant descriptive metadata in XML format
 */

function archive_dacs_escape_xml(string $text): string
{
    return htmlspecialchars($text, ENT_QUOTES | ENT_XML1, 'UTF-8');
}

function archive_dacs_format_date(string $dateString): string
{
    // Try to parse date from description or return current date
    $matches = [];
    if (preg_match('/(\d{4})-(\d{2})-(\d{2})/', $dateString, $matches)) {
        return "{$matches[1]}-{$matches[2]}-{$matches[3]}";
    }
    if (preg_match('/(\d{4})/', $dateString, $matches)) {
        return "{$matches[1]}-01-01";
    }
    return date('Y-m-d');
}

function archive_dacs_build_extent(array $record): string
{
    $extent_parts = [];
    
    if (!empty($record['collection'])) {
        $extent_parts[] = 'Collection: ' . $record['collection'];
    }
    if (!empty($record['container_id'])) {
        $extent_parts[] = 'Container: ' . $record['container_id'];
    }
    
    return !empty($extent_parts) ? implode('; ', $extent_parts) : '1 item';
}

function archive_dacs_build_location(array $record): string
{
    $location_parts = [];
    
    if (!empty($record['range_code'])) {
        $location_parts[] = $record['range_code'];
    }
    if (!empty($record['shelf_code'])) {
        $location_parts[] = $record['shelf_code'];
    }
    if (!empty($record['container_id'])) {
        $location_parts[] = $record['container_id'];
    }
    if (!empty($record['collection'])) {
        $location_parts[] = $record['collection'];
    }
    
    return !empty($location_parts) ? implode(' > ', $location_parts) : 'Unlocated';
}

/**
 * Export single record as DACS XML element
 */
function archive_dacs_record_to_xml(array $record): string
{
    $id = archive_dacs_escape_xml((string)($record['id'] ?? ''));
    $refCode = archive_dacs_escape_xml((string)($record['reference_code'] ?? ''));
    $title = archive_dacs_escape_xml((string)($record['item_title'] ?? ''));
    $description = archive_dacs_escape_xml((string)($record['description'] ?? ''));
    $recordType = archive_dacs_escape_xml((string)($record['record_type'] ?? 'item'));
    
    $extent = archive_dacs_build_extent($record);
    $location = archive_dacs_build_location($record);
    $createdDate = archive_dacs_format_date($description);
    
    $xml = "  <archival-object type=\"{$recordType}\" id=\"record-{$id}\">\n";
    $xml .= "    <!-- DACS Element 2.1: Reference Code (Unique Identifier) -->\n";
    $xml .= "    <reference-code>{$refCode}</reference-code>\n";
    $xml .= "    <!-- DACS Element 3.1: Title -->\n";
    $xml .= "    <title>{$title}</title>\n";
    
    if (!empty($record['reference_code'])) {
        $xml .= "    <!-- DACS Element 2.2: Identifier -->\n";
        $xml .= "    <identifier>{$refCode}</identifier>\n";
    }
    
    $xml .= "    <!-- DACS Element 4.1.2: Date (Coverage) -->\n";
    $xml .= "    <date-range>\n";
    $xml .= "      <start-date>{$createdDate}</start-date>\n";
    $xml .= "      <end-date>{$createdDate}</end-date>\n";
    $xml .= "    </date-range>\n";
    
    $xml .= "    <!-- DACS Element 3.2: Scope and Content -->\n";
    $xml .= "    <scope-and-content>\n";
    $xml .= "      <abstract>{$description}</abstract>\n";
    $xml .= "    </scope-and-content>\n";
    
    $xml .= "    <!-- DACS Element 4.1.1: Extent -->\n";
    $xml .= "    <extent>{$extent}</extent>\n";
    
    $xml .= "    <!-- DACS Element 6.4.1: Physical Location -->\n";
    $xml .= "    <location>\n";
    $xml .= "      <physical-location>{$location}</physical-location>\n";
    if (!empty($record['range_code'])) {
        $xml .= "      <range-code>" . archive_dacs_escape_xml((string)$record['range_code']) . "</range-code>\n";
    }
    if (!empty($record['shelf_code'])) {
        $xml .= "      <shelf-code>" . archive_dacs_escape_xml((string)$record['shelf_code']) . "</shelf-code>\n";
    }
    $xml .= "    </location>\n";
    
    if (!empty($record['source_path'])) {
        $xml .= "    <!-- DACS Element 5.2: Archival History -->\n";
        $xml .= "    <archival-history>\n";
        $xml .= "      <source>" . archive_dacs_escape_xml((string)$record['source_path']) . "</source>\n";
        $xml .= "    </archival-history>\n";
    }
    
    $xml .= "  </archival-object>\n";
    
    return $xml;
}

/**
 * Export collection of records as DACS XML document
 */
function archive_dacs_records_to_xml(array $records, string $repositoryName = 'Archive'): string
{
    $xml = "<?xml version=\"1.0\" encoding=\"UTF-8\"?>\n";
    $xml .= "<?xml-stylesheet type=\"text/xsl\" href=\"/dacs.xsl\"?>\n";
    $xml .= "<collection xmlns=\"http://www.loc.gov/ead/\" xmlns:dacs=\"http://www.archivists.org/dacs/\">\n";
    
    $xml .= "  <!-- EAD Header (Encoded Archival Description Wrapper) -->\n";
    $xml .= "  <eadheader>\n";
    $xml .= "    <eadid>" . archive_dacs_escape_xml($repositoryName) . "-" . date('YmdHis') . "</eadid>\n";
    $xml .= "    <filedesc>\n";
    $xml .= "      <titlestmt>\n";
    $xml .= "        <titleproper>Archive Inventory Export</titleproper>\n";
    $xml .= "        <subtitle>DACS-Compliant Descriptive Metadata</subtitle>\n";
    $xml .= "      </titlestmt>\n";
    $xml .= "      <publicationstmt>\n";
    $xml .= "        <publisher>" . archive_dacs_escape_xml($repositoryName) . "</publisher>\n";
    $xml .= "        <date>" . date('Y-m-d') . "</date>\n";
    $xml .= "      </publicationstmt>\n";
    $xml .= "    </filedesc>\n";
    $xml .= "    <profiledesc>\n";
    $xml .= "      <creation>Export generated " . date('Y-m-d H:i:s') . " UTC</creation>\n";
    $xml .= "    </profiledesc>\n";
    $xml .= "  </eadheader>\n";
    
    $xml .= "  <!-- Collection Contents -->\n";
    $xml .= "  <archival-collection>\n";
    $xml .= "    <repository>" . archive_dacs_escape_xml($repositoryName) . "</repository>\n";
    $xml .= "    <export-timestamp>" . date('Y-m-d\TH:i:s\Z') . "</export-timestamp>\n";
    $xml .= "    <record-count>" . count($records) . "</record-count>\n";
    $xml .= "\n";
    
    foreach ($records as $record) {
        $xml .= archive_dacs_record_to_xml($record);
    }
    
    $xml .= "  </archival-collection>\n";
    $xml .= "</collection>\n";
    
    return $xml;
}

/**
 * Fetch records for export from database
 */
function archive_export_get_records(PDO $pdo, ?int $recordId = null, ?string $query = null): array
{
    $sql = "
        SELECT
            r.id,
            r.record_type,
            r.reference_code,
            r.item_title,
            r.description,
            r.range_code,
            r.shelf_code,
            r.container_id,
            r.collection,
            r.location_path,
            r.source_path
        FROM records r
        WHERE r.deleted_at IS NULL
    ";
    
    $params = [];
    
    if ($recordId !== null) {
        $sql .= " AND r.id = :record_id";
        $params[':record_id'] = $recordId;
    } elseif ($query !== null && $query !== '') {
        $query = '%' . $query . '%';
        $sql .= " AND (r.item_title LIKE :query OR r.description LIKE :query OR r.reference_code LIKE :query)";
        $params[':query'] = $query;
    }
    
    $sql .= " ORDER BY r.range_code, r.shelf_code, r.container_id, r.reference_code";
    
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    
    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}
