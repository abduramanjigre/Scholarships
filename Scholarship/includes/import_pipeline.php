<?php

require_once __DIR__ . '/db.php';
require_once __DIR__ . '/auth.php';
require_once __DIR__ . '/admin_helpers.php';
require_once __DIR__ . '/../src/import/scholarship_import.php';

use ScholarshipImport\FileReader;
use ScholarshipImport\ScholarshipValidator;
use ScholarshipImport\TermMapper;

const IMPORT_STORAGE = __DIR__ . '/../storage/imports';
const IMPORT_MAX_ROWS = 5000;

function import_workbook_xml(ZipArchive $zip, string $name, int $maxBytes): ?SimpleXMLElement
{
    $entry = $zip->statName($name);
    if ($entry === false) {
        return null;
    }
    if ($entry['size'] > $maxBytes) {
        throw new RuntimeException('An Excel workbook component exceeds the import size limit.');
    }
    $xml = $zip->getFromName($name, $maxBytes + 1);
    if ($xml === false || strlen($xml) > $maxBytes) {
        throw new RuntimeException('Could not read an Excel workbook component.');
    }
    $document = simplexml_load_string($xml, 'SimpleXMLElement', LIBXML_NONET | LIBXML_NOERROR | LIBXML_NOWARNING);
    if ($document === false) {
        throw new RuntimeException('An Excel workbook component contains invalid XML.');
    }
    return $document;
}

/**
 * Namespace of an XLSX element. Excel writes <workbook xmlns="...">, but other tools
 * (e.g. the .NET Open XML SDK) write <x:workbook xmlns:x="...">. SimpleXML only sees
 * prefixed children when asked for them by namespace, so always go through these helpers.
 */
function xlsx_ns(SimpleXMLElement $element): string
{
    $own = $element->getNamespaces(false);
    return $own ? (string)reset($own) : '';
}

function xlsx_children(SimpleXMLElement $element): SimpleXMLElement
{
    return $element->children(xlsx_ns($element));
}

/** Parse one uploaded .csv or .xlsx into the FileReader row structure. */
function import_parse(string $path, string $name): array
{
    if (strtolower(pathinfo($name, PATHINFO_EXTENSION)) === 'csv') {
        return FileReader::csv($path, $name, IMPORT_MAX_ROWS);
    }
    if (!class_exists('ZipArchive') || !function_exists('simplexml_load_string')) {
        throw new RuntimeException('Enable the PHP zip and SimpleXML extensions for XLSX imports.');
    }
    $zip = new ZipArchive();
    if ($zip->open($path) !== true) {
        throw new RuntimeException('Cannot open Excel workbook.');
    }
    try {
        $shared = [];
        $sharedStrings = import_workbook_xml($zip, 'xl/sharedStrings.xml', 8 * 1024 * 1024);
        if ($sharedStrings !== null) {
            foreach (xlsx_children($sharedStrings)->si as $si) {
                $parts = $si->xpath('.//*[local-name()="t"]');
                $shared[] = implode('', array_map(static fn($t) => (string)$t, $parts ?: []));
            }
        }
        $workbook = import_workbook_xml($zip, 'xl/workbook.xml', 1024 * 1024);
        $relationships = import_workbook_xml($zip, 'xl/_rels/workbook.xml.rels', 1024 * 1024);
        $wb = $workbook === null ? null : xlsx_children($workbook);
        if ($wb === null || $relationships === null || !isset($wb->sheets) || !isset(xlsx_children($wb->sheets)->sheet[0])) {
            throw new RuntimeException('Excel workbook has no readable worksheet.');
        }
        $firstSheet = xlsx_children($wb->sheets)->sheet[0];
        $workbookPr = isset($wb->workbookPr) ? $wb->workbookPr : null;
        $dateSystem = $workbookPr !== null && in_array((string)$workbookPr->attributes()['date1904'], ['1', 'true'], true) ? '1904' : '1900';
        // r:id may use the transitional or the strict OOXML relationships namespace.
        $relationshipId = '';
        foreach (['http://schemas.openxmlformats.org/officeDocument/2006/relationships',
                  'http://purl.oclc.org/ooxml/officeDocument/relationships'] as $relNs) {
            $relationshipId = (string)$firstSheet->attributes($relNs)['id'];
            if ($relationshipId !== '') break;
        }
        $sheetPath = '';
        foreach (xlsx_children($relationships)->Relationship as $relationship) {
            if ((string)$relationship->attributes()['Id'] === $relationshipId
                && (string)$relationship->attributes()['TargetMode'] !== 'External'
                && str_ends_with((string)$relationship->attributes()['Type'], '/worksheet')) {
                $target = (string)$relationship->attributes()['Target'];
                $sheetPath = str_starts_with($target, '/') ? substr($target, 1) : 'xl/' . $target;
                break;
            }
        }
        $doc = $sheetPath !== '' ? import_workbook_xml($zip, $sheetPath, 16 * 1024 * 1024) : null;
        if ($doc === null) throw new RuntimeException('First Excel worksheet not found.');

        $rows = [];
        $sheetNs = xlsx_ns($doc);
        foreach ($doc->children($sheetNs)->sheetData->children($sheetNs)->row as $row) {
            $cells = [];
            foreach ($row->children($sheetNs)->c as $cell) {
                $ref = (string)$cell->attributes()['r'];
                preg_match('/^[A-Z]+/', $ref, $m);
                $col = 0;
                foreach (str_split($m[0] ?? 'A') as $ch) $col = $col * 26 + ord($ch) - 64;
                $idx = $col - 1;
                $type = (string)$cell->attributes()['t'];
                $val = (string)$cell->children($sheetNs)->v;
                if ($type === 's') $val = $shared[(int)$val] ?? '';
                if ($type === 'inlineStr') {
                    $parts = $cell->xpath('.//*[local-name()="t"]');
                    $val = implode('', array_map(static fn($t) => (string)$t, $parts ?: []));
                }
                // Numeric cells stay numeric so the cleaner can read Excel date serials
                // (e.g. 46313 -> 2026-10-18). Without this every real Excel date failed.
                if (($type === '' || $type === 'n') && is_numeric($val)) {
                    $val = $val + 0;
                }
                if ($val === '') continue;
                if ($idx > 100) throw new RuntimeException('Excel worksheet has too many columns.');
                $cells[$idx] = $val;
            }
            if ($cells) {
                $rowNumber = (int)$row->attributes()['r'] ?: count($rows) + 1;
                if ($rowNumber > IMPORT_MAX_ROWS) {
                    throw new RuntimeException('Maximum ' . IMPORT_MAX_ROWS . ' worksheet rows, including the header.');
                }
                if ($rowNumber <= count($rows)) throw new RuntimeException('Invalid Excel worksheet row order.');
                $rows = array_pad($rows, $rowNumber - 1, []);
                $max = max(array_keys($cells));
                $rows[] = array_replace(array_fill(0, $max + 1, ''), $cells);
            }
        }
        return FileReader::fromRows($rows, $name, $dateSystem);
    } finally {
        $zip->close();
    }
}

function contributor_from_filename(string $name): ?string
{
    return preg_match('/^([A-Za-z\'-]+)_([A-Za-z\'-]+)/', pathinfo($name, PATHINFO_FILENAME), $m)
        ? $m[2] . ' ' . $m[1]
        : null;
}

function import_lookups(PDO $pdo): array
{
    return [
        'categories' => $pdo->query('SELECT category_name FROM categories')->fetchAll(PDO::FETCH_COLUMN),
        'fields_of_study' => $pdo->query('SELECT field_name FROM fields_of_study')->fetchAll(PDO::FETCH_COLUMN),
    ];
}

/**
 * Parse, clean and validate uploaded files; store every row in the staging table.
 * Nothing touches the live scholarships table here (FR-IMP-03).
 */
function import_stage(array $uploads): array
{
    $pdo = db();
    $parsed = [];
    $failures = [];

    foreach ($uploads as $u) {
        if ($u['status'] !== 'Uploaded') {
            $failures[] = $u;
            continue;
        }
        $path = IMPORT_STORAGE . '/' . $u['stored_name'];
        try {
            $parsed[] = import_parse($path, $u['name']);
        } catch (Throwable $e) {
            $failures[] = ['name' => $u['name'], 'status' => 'Error', 'reason' => user_error_message($e)];
        } finally {
            // Uploaded files are not kept once parsed.
            if (is_file($path)) @unlink($path);
        }
    }
    if (!$parsed) {
        return ['batch_ids' => [], 'failures' => $failures];
    }

    // Duplicates (same name + same URL) are checked against ACTIVE live records (archived ones may be re-imported).
    $live = $pdo->query("SELECT scholarship_id, official_url, scholarship_name FROM scholarships WHERE status = 'Active'")->fetchAll();
    $report = (new ScholarshipValidator($live, import_lookups($pdo)))->validateFiles($parsed);

    $pdo->beginTransaction();
    try {
        $ids = [];
        $batchStmt = $pdo->prepare('INSERT INTO import_batches
            (uploaded_by_user_id, file_name, contributing_student, status, total_rows, valid_rows, invalid_rows,
             ready_rows, warning_rows, duplicate_rows, error_rows)
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)');
        $rowStmt = $pdo->prepare('INSERT INTO import_staging_rows
            (import_batch_id, source_row, raw_data, validation_status, error_message) VALUES (?, ?, ?, ?, ?)');

        foreach ($report['files'] as $file) {
            $c = $file['counts'];
            $batchStmt->execute([
                acting_user_id(), $file['file_name'], contributor_from_filename($file['file_name']), 'Staged',
                $file['total_rows'], $c['Ready'] + $c['Warning'], $c['Duplicate'] + $c['Error'],
                $c['Ready'], $c['Warning'], $c['Duplicate'], $c['Error'],
            ]);
            $ids[$file['file_index']] = (int)$pdo->lastInsertId();
        }
        foreach ($report['rows'] as $row) {
            $rowStmt->execute([
                $ids[$row['file_index']],
                $row['row_number'],
                json_encode(['raw' => $row['raw_data'], 'clean' => $row['cleaned_data'], 'issues' => $row['issues']],
                    JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
                $row['status'],
                implode('; ', array_column($row['issues'], 'message')),
            ]);
        }
        foreach ($report['files'] as $file) {
            admin_log($pdo, 'import', 'import_batches', $ids[$file['file_index']], [
                'file' => $file['file_name'],
                'rows' => $file['total_rows'],
                'counts' => $file['counts'],
            ]);
        }
        $pdo->commit();
        return ['batch_ids' => array_values($ids), 'failures' => $failures];
    } catch (Throwable $e) {
        $pdo->rollBack();
        throw $e;
    }
}

/** Recalculate per-status counts on a batch from its staging rows. */
function import_refresh_counts(PDO $pdo, int $batchId): void
{
    $pdo->prepare("UPDATE import_batches b SET
        ready_rows     = (SELECT COUNT(*) FROM import_staging_rows r WHERE r.import_batch_id = b.import_batch_id AND r.validation_status = 'Ready'),
        warning_rows   = (SELECT COUNT(*) FROM import_staging_rows r WHERE r.import_batch_id = b.import_batch_id AND r.validation_status = 'Warning'),
        duplicate_rows = (SELECT COUNT(*) FROM import_staging_rows r WHERE r.import_batch_id = b.import_batch_id AND r.validation_status = 'Duplicate'),
        error_rows     = (SELECT COUNT(*) FROM import_staging_rows r WHERE r.import_batch_id = b.import_batch_id AND r.validation_status = 'Error'),
        valid_rows     = ready_rows + warning_rows,
        invalid_rows   = duplicate_rows + error_rows
        WHERE b.import_batch_id = ?")->execute([$batchId]);
}

/** Link names (already mapped by the validator) to lookup IDs. */
function import_link_names(PDO $pdo, int $sid, array $names, string $lookup, string $idCol, string $nameCol, string $join): void
{
    $find = $pdo->prepare("SELECT $idCol FROM $lookup WHERE $nameCol = ?");
    $ins = $pdo->prepare("INSERT IGNORE INTO $join (scholarship_id, $idCol) VALUES (?, ?)");
    foreach ($names as $name) {
        $find->execute([$name]);
        if ($id = $find->fetchColumn()) {
            $ins->execute([$sid, $id]);
        }
    }
}

/**
 * Commit Ready + Warning rows of a staged batch in ONE transaction (FR-IMP-08).
 * Rows whose URL became active since staging (e.g. another batch was committed first)
 * are re-marked Duplicate and skipped instead of failing the whole batch.
 * @return array{inserted:int, skipped_duplicates:int}
 */
function import_commit(int $id, ?int $nationalThemeId = null): array
{
    $pdo = db();
    $pdo->beginTransaction();
    try {
        $batch = $pdo->prepare('SELECT * FROM import_batches WHERE import_batch_id = ? FOR UPDATE');
        $batch->execute([$id]);
        $b = $batch->fetch();
        if (!$b || $b['status'] !== 'Staged') {
            throw new RuntimeException('Batch #' . $id . ' is not staged (it may already be committed).');
        }
        if ($nationalThemeId !== null) {
            $q = $pdo->prepare('SELECT 1 FROM national_themes WHERE national_theme_id = ?');
            $q->execute([$nationalThemeId]);
            if (!$q->fetchColumn()) throw new InvalidArgumentException('Choose a valid national theme.');
        }

        $lookups = import_lookups($pdo);
        $rows = $pdo->prepare('SELECT * FROM import_staging_rows WHERE import_batch_id = ? ORDER BY source_row');
        $rows->execute([$id]);
        $rows = $rows->fetchAll();

        $typeStmt = $pdo->prepare('SELECT provider_type_id FROM provider_types WHERE provider_type_name = ?');
        $findProvider = $pdo->prepare('SELECT provider_id FROM providers WHERE provider_name = ? AND provider_type_id = ? ORDER BY provider_id LIMIT 1');
        $insProvider = $pdo->prepare('INSERT INTO providers (provider_name, provider_type_id) VALUES (?, ?)');
        $stateStmt = $pdo->prepare('SELECT state_id FROM states WHERE state_code = ?');
        $dupStmt = $pdo->prepare("SELECT scholarship_id FROM scholarships WHERE active_key = SHA2(CONCAT(?, '|', LOWER(TRIM(?))), 256)");
        $markDup = $pdo->prepare("UPDATE import_staging_rows SET validation_status = 'Duplicate',
            error_message = CONCAT_WS('; ', NULLIF(error_message, ''),
                CONCAT('Same name and official URL became active before this batch was committed (scholarship #', ?, ').'))
            WHERE staging_row_id = ?");
        $gradeStmt = $pdo->prepare('INSERT IGNORE INTO scholarship_grades (scholarship_id, grade_level_id) SELECT ?, grade_level_id FROM grade_levels WHERE grade_number = ?');

        $fields = ['scholarship_name', 'official_url', 'normalized_url', 'discovery_source', 'national_vs_local', 'middle_high_both',
            'award_min', 'award_max', 'number_of_awards', 'renewable', 'maximum_potential_value', 'application_open_date',
            'application_deadline', 'rolling_deadline', 'residency_requirement', 'minimum_gpa', 'financial_need_required',
            'essay_required', 'recommendation_required', 'transcript_test_required', 'community_service_requirement',
            'leadership_requirement', 'other_eligibility_requirements', 'application_method', 'verification_date', 'notes'];
        $cols = array_merge(['provider_id', 'state_id', 'import_batch_id', 'created_by_user_id', 'contributing_student', 'national_theme_id'], $fields);
        $insert = $pdo->prepare('INSERT INTO scholarships (' . implode(',', $cols) . ') VALUES (' . implode(',', array_fill(0, count($cols), '?')) . ')');

        $inserted = 0;
        $skipped = 0;
        foreach ($rows as $row) {
            if (!in_array($row['validation_status'], ['Ready', 'Warning'], true)) continue;

            $d = json_decode($row['raw_data'], true, 512, JSON_THROW_ON_ERROR)['clean'];
            $d['rolling_deadline'] = (int)($d['rolling_deadline'] ?? false);

            // Re-check duplicates at commit time.
            $dupStmt->execute([$d['normalized_url'], (string)$d['scholarship_name']]);
            if ($existing = $dupStmt->fetchColumn()) {
                $markDup->execute([$existing, $row['staging_row_id']]);
                $skipped++;
                continue;
            }

            $typeStmt->execute([$d['provider_type']]);
            $typeId = $typeStmt->fetchColumn();
            if (!$typeId) throw new RuntimeException('Unknown provider type: ' . $d['provider_type']);

            $findProvider->execute([$d['provider_name'], $typeId]);
            $providerId = $findProvider->fetchColumn();
            if (!$providerId) {
                $insProvider->execute([$d['provider_name'], $typeId]);
                $providerId = (int)$pdo->lastInsertId();
            }

            $stateStmt->execute([$d['state_code']]);
            $stateId = $stateStmt->fetchColumn();
            if (!$stateId) throw new RuntimeException('Unknown state code: ' . ($d['state_code'] ?? ''));

            $themeId = ($d['national_vs_local'] === 'National') ? $nationalThemeId : null;
            $vals = array_merge(
                [(int)$providerId, (int)$stateId, $id, acting_user_id(), $b['contributing_student'], $themeId],
                array_map(static fn($f) => $d[$f] ?? null, $fields)
            );
            $insert->execute($vals);
            $sid = (int)$pdo->lastInsertId();

            foreach ($d['grade_levels'] ?? [] as $grade) {
                $gradeStmt->execute([$sid, $grade]);
            }

            // Rows staged before the term mapping existed only have the raw text.
            $categoryNames = $d['category_names'] ?? TermMapper::map((string)($d['categories'] ?? ''), $lookups['categories'], TermMapper::CATEGORY_SYNONYMS)[0];
            $fieldNames = $d['field_names'] ?? TermMapper::map((string)($d['fields_of_study'] ?? ''), $lookups['fields_of_study'], TermMapper::FIELD_SYNONYMS)[0];
            import_link_names($pdo, $sid, $categoryNames, 'categories', 'category_id', 'category_name', 'scholarship_categories');
            import_link_names($pdo, $sid, $fieldNames, 'fields_of_study', 'field_id', 'field_name', 'scholarship_fields');
            $inserted++;
        }

        $pdo->prepare("UPDATE import_batches SET status = 'Committed', committed_at = NOW(), national_theme_id = ? WHERE import_batch_id = ?")
            ->execute([$nationalThemeId, $id]);
        import_refresh_counts($pdo, $id);
        admin_log($pdo, 'commit', 'import_batches', $id, [
            'file' => $b['file_name'],
            'inserted' => $inserted,
            'skipped_duplicates_at_commit' => $skipped,
            'national_theme_id' => $nationalThemeId,
        ]);
        $pdo->commit();
        return ['inserted' => $inserted, 'skipped_duplicates' => $skipped];
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) $pdo->rollBack();
        throw $e;
    }
}

/** Number of scholarships in a committed batch that an admin has changed since import. */
function import_edited_count(PDO $pdo, int $id): int
{
    $q = $pdo->prepare('SELECT COUNT(*) FROM scholarships WHERE import_batch_id = ? AND updated_by_user_id IS NOT NULL');
    $q->execute([$id]);
    return (int)$q->fetchColumn();
}

/**
 * Remove every scholarship a committed batch created (FR-IMP-10).
 * Refuses when records were edited after import unless $force is true,
 * so admin corrections are not silently lost.
 */
function import_rollback(int $id, bool $force = false): int
{
    $pdo = db();
    $pdo->beginTransaction();
    try {
        $stmt = $pdo->prepare('SELECT status, file_name FROM import_batches WHERE import_batch_id = ? FOR UPDATE');
        $stmt->execute([$id]);
        $b = $stmt->fetch();
        if (!$b || $b['status'] !== 'Committed') {
            throw new RuntimeException('Only committed batches can be rolled back.');
        }
        $edited = import_edited_count($pdo, $id);
        if ($edited > 0 && !$force) {
            throw new RuntimeException("$edited scholarship(s) from this batch were edited after import. "
                . 'Rolling back will delete those edits too. Tick "Delete edited records too" to continue.');
        }
        // scholarship_grades / categories / fields / saved_scholarships cascade on delete.
        $del = $pdo->prepare('DELETE FROM scholarships WHERE import_batch_id = ?');
        $del->execute([$id]);
        $deleted = $del->rowCount();
        $pdo->prepare("UPDATE import_batches SET status = 'Rolled Back', rolled_back_at = NOW() WHERE import_batch_id = ?")->execute([$id]);
        admin_log($pdo, 'rollback', 'import_batches', $id, ['file' => $b['file_name'], 'deleted' => $deleted, 'edited_records_deleted' => $edited]);
        $pdo->commit();
        return $deleted;
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) $pdo->rollBack();
        throw $e;
    }
}

/** Throw away a staged batch that should not be committed. */
function import_discard(int $id): void
{
    $pdo = db();
    $q = $pdo->prepare("UPDATE import_batches SET status = 'Discarded' WHERE import_batch_id = ? AND status = 'Staged'");
    $q->execute([$id]);
    if ($q->rowCount() !== 1) {
        throw new RuntimeException('Only staged batches can be discarded.');
    }
    admin_log($pdo, 'discard', 'import_batches', $id, 'Discarded staged batch');
}
