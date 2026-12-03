<?php
/**
 * Scholarship CSV and Excel export.
 * Exports scholarship records using the official import template columns.
 */

require_once __DIR__ . '/../includes/app.php';
require_role(['Administrator', 'Super-admin']);

require_once __DIR__ . '/../src/import/scholarship_import.php';
require_once __DIR__ . '/../includes/scholarship_workbook.php';

// Read and validate export filters.
$status = $_GET['status'] ?? 'Active';
if (!in_array($status, ['Active', 'Archived', 'All'], true)) {
    $status = 'Active';
}

$state = filter_input(INPUT_GET, 'state', FILTER_VALIDATE_INT);
$batch = filter_input(INPUT_GET, 'batch', FILTER_VALIDATE_INT);
$provider = filter_input(INPUT_GET, 'provider', FILTER_VALIDATE_INT);
$theme = $_GET['theme'] ?? '';
$student = $_GET['student'] ?? '';
$quality = $_GET['quality'] ?? '';

$where = [];
$params = [];

// Status filter.
if ($status !== 'All') {
    $where[] = 's.status = ?';
    $params[] = $status;
}

// State filter.
if ($state !== false && $state !== null && $state > 0) {
    $where[] = 's.state_id = ?';
    $params[] = $state;
}

// Import batch filter.
if ($batch !== false && $batch !== null && $batch > 0) {
    $where[] = 's.import_batch_id = ?';
    $params[] = $batch;
}

// Provider filter.
if ($provider !== false && $provider !== null && $provider > 0) {
    $where[] = 's.provider_id = ?';
    $params[] = $provider;
}

// National theme filter.
if ($theme === 'none') {
    $where[] = "s.national_vs_local = 'National'
                AND s.national_theme_id IS NULL";
} elseif (ctype_digit((string)$theme) && (int)$theme > 0) {
    $where[] = 's.national_theme_id = ?';
    $params[] = (int)$theme;
}

// Contributing student filter.
if ($student === '(none)') {
    $where[] = 's.contributing_student IS NULL';
} elseif ($student !== '') {
    $where[] = 's.contributing_student = ?';
    $params[] = $student;
}

// Data quality filter.
switch ($quality) {
    case 'stale':
        $where[] = 's.verification_date <
                    (CURDATE() - INTERVAL 6 MONTH)';
        break;

    case 'expired':
        $where[] = "s.rolling_deadline = 0
                    AND s.application_deadline < CURDATE()";
        break;

    case 'no_fields':
        $where[] = 'NOT EXISTS (
            SELECT 1
            FROM scholarship_fields sf
            WHERE sf.scholarship_id = s.scholarship_id
        )';
        break;
}

// Build the SQL query. Subqueries prevent duplicate scholarship rows
// when a scholarship has multiple grades, categories, or fields.
$sql = "
    SELECT
        s.scholarship_name,
        p.provider_name,
        pt.provider_type_name,
        s.official_url,
        s.discovery_source,

        CASE
            WHEN s.national_vs_local = 'National' THEN 'National'
            ELSE COALESCE(st.state_name, '')
        END AS state_region,

        s.national_vs_local,

        s.middle_high_both,

        (
            SELECT GROUP_CONCAT(
                DISTINCT c.category_name
                ORDER BY c.category_name
                SEPARATOR ', '
            )
            FROM scholarship_categories sc
            JOIN categories c
                ON c.category_id = sc.category_id
            WHERE sc.scholarship_id = s.scholarship_id
        ) AS categories,

        (
            SELECT GROUP_CONCAT(
                DISTINCT f.field_name
                ORDER BY f.field_name
                SEPARATOR ', '
            )
            FROM scholarship_fields sf
            JOIN fields_of_study f
                ON f.field_id = sf.field_id
            WHERE sf.scholarship_id = s.scholarship_id
        ) AS fields_of_study,

        s.award_min,
        s.award_max,
        s.number_of_awards,
        s.renewable,
        s.maximum_potential_value,
        s.application_open_date,
        s.application_deadline,
        s.rolling_deadline,
        s.residency_requirement,
        s.minimum_gpa,
        s.financial_need_required,
        s.essay_required,
        s.recommendation_required,
        s.transcript_test_required,
        s.community_service_requirement,
        s.leadership_requirement,
        s.other_eligibility_requirements,
        s.application_method,
        s.verification_date,
        s.notes,

        (
            SELECT GROUP_CONCAT(
                DISTINCT gl.grade_number
                ORDER BY gl.grade_number
                SEPARATOR ', '
            )
            FROM scholarship_grades sg
            JOIN grade_levels gl
                ON gl.grade_level_id = sg.grade_level_id
            WHERE sg.scholarship_id = s.scholarship_id
        ) AS grade_levels

    FROM scholarships s
    LEFT JOIN providers p
        ON p.provider_id = s.provider_id
    LEFT JOIN provider_types pt
        ON pt.provider_type_id = p.provider_type_id
    LEFT JOIN states st
        ON st.state_id = s.state_id
";

if ($where) {
    $sql .= ' WHERE ' . implode(' AND ', $where);
}

$sql .= ' ORDER BY s.scholarship_name, s.scholarship_id';

$stmt = $pdo->prepare($sql);
$stmt->execute($params);

// Format an amount in a way the existing importer understands.
function exportMoney($value): string
{
    if ($value === null || $value === '') {
        return '';
    }

    $number = number_format((float)$value, 2, '.', ',');
    $number = rtrim(rtrim($number, '0'), '.');

    return '$' . $number;
}

// Build the award amount from its stored minimum and maximum.
function exportAwardAmount($minimum, $maximum): string
{
    if ($minimum === null && $maximum === null) {
        return '';
    }

    if ($minimum === null) {
        return exportMoney($maximum);
    }

    if ($maximum === null || (float)$minimum === (float)$maximum) {
        return exportMoney($minimum);
    }

    return exportMoney($minimum) . ' - ' . exportMoney($maximum);
}

function scholarship_export_rows(PDOStatement $stmt): Generator
{
    yield array_values(\ScholarshipImport\Template::FIELDS);
    while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
        $awardAmount = exportAwardAmount(
            $row['award_min'],
            $row['award_max']
        );

        $deadline = $row['rolling_deadline']
            ? 'Rolling'
            : ($row['application_deadline'] ?? '');

        $record = [
            'scholarship_name' => $row['scholarship_name'],
            'provider_name' => $row['provider_name'],
            'provider_type' => $row['provider_type_name'],
            'official_url' => $row['official_url'],
            'discovery_source' => $row['discovery_source'],
            'state_region' => $row['state_region'],
            'national_vs_local' => $row['national_vs_local'],
            'grade_levels' => $row['grade_levels'],
            'middle_high_both' => $row['middle_high_both'],
            'categories' => $row['categories'],
            'fields_of_study' => $row['fields_of_study'],
            'award_amount' => $awardAmount,
            'number_of_awards' => $row['number_of_awards'],
            'renewable' => $row['renewable'],
            'maximum_potential_value' =>
                exportMoney($row['maximum_potential_value']),
            'application_open_date' => $row['application_open_date'],
            'application_deadline' => $deadline,
            'residency_requirement' => $row['residency_requirement'],
            'minimum_gpa' => $row['minimum_gpa'],
            'financial_need_required' => $row['financial_need_required'],
            'essay_required' => $row['essay_required'],
            'recommendation_required' => $row['recommendation_required'],
            'transcript_test_required' => $row['transcript_test_required'],
            'community_service_requirement' =>
                $row['community_service_requirement'],
            'leadership_requirement' => $row['leadership_requirement'],
            'other_eligibility_requirements' =>
                $row['other_eligibility_requirements'],
            'application_method' => $row['application_method'],
            'verification_date' => $row['verification_date'],
            'notes' => $row['notes'],
        ];

        $csvRow = [];

        foreach (\ScholarshipImport\Template::FIELDS as $field => $heading) {
            $csvRow[] = $record[$field] ?? '';
        }

        yield $csvRow;
    }
}

$excel = ($_GET['format'] ?? '') === 'xlsx';
$filename = 'scholarships_export_' . date('Ymd_His') . ($excel ? '.xlsx' : '.csv');

// Record who exported what (FR-SA-05). A logging failure must not block the download.
try {
    admin_log($pdo, 'export', 'scholarships', null, [
        'format' => $excel ? 'xlsx' : 'csv',
        'filters' => array_filter($_GET, static fn($value, $key) => $key !== 'format' && is_string($value) && $value !== '', ARRAY_FILTER_USE_BOTH),
    ]);
} catch (Throwable $error) {
    error_log('Export audit failed: ' . $error->getMessage());
}
$rows = scholarship_export_rows($stmt);

if ($excel) {
    if (!class_exists('ZipArchive') || !class_exists('XMLWriter')) {
        http_response_code(500);
        exit('Enable the PHP zip and xmlwriter extensions for Excel exports.');
    }
    $path = tempnam(sys_get_temp_dir(), 'scholarships-');
    if ($path === false) {
        http_response_code(500);
        exit('Could not create the Excel download.');
    }
    try {
        write_scholarship_workbook($path, $rows);
        header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
        header('Content-Disposition: attachment; filename="' . $filename . '"');
        header('Cache-Control: no-store');
        readfile($path);
    } catch (Throwable $error) {
        http_response_code(500);
        echo user_error_message($error);
    } finally {
        unlink($path);
    }
    exit;
}

header('Content-Type: text/csv; charset=utf-8');
header('Content-Disposition: attachment; filename="' . $filename . '"');
header('Cache-Control: no-store');
$out = fopen('php://output', 'wb');
fwrite($out, "\xEF\xBB\xBF");
foreach ($rows as $record) {
    fputcsv($out, $record, ',', '"', '');
}

fclose($out);
exit;
