<?php
/**
 * CLI regression checks for the Iteration 4 fixes.
 * Run from the project root:  php tests/test_iteration4_fixes.php
 * Needs includes/config.php (the import pipeline opens the DB connection).
 */
declare(strict_types=1);

if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}

require_once __DIR__ . '/../includes/import_pipeline.php';

use ScholarshipImport\TermMapper;
use ScholarshipImport\ScholarshipValidator;

$failures = 0;
function check(string $label, bool $ok): void
{
    global $failures;
    echo ($ok ? '[PASS] ' : '[FAIL] '), $label, PHP_EOL;
    if (!$ok) $failures++;
}

// I1: category / field text maps to lookup names
$fields = ['Arts & Humanities', 'Business & Finance', 'General/Undecided', 'Healthcare & Medicine'];
[$m, $u] = TermMapper::map('Any', $fields, TermMapper::FIELD_SYNONYMS);
check('"Any" maps to General/Undecided', $m === ['General/Undecided'] && $u === []);
[$m, $u] = TermMapper::map('Arts & Humanities; Business & Finance (marketing/advertising)', $fields, TermMapper::FIELD_SYNONYMS);
check('Splits on ";" and drops "(...)" notes', $m === ['Arts & Humanities', 'Business & Finance'] && $u === []);
[$m, $u] = TermMapper::map('Agriculture / agribusiness', $fields, TermMapper::FIELD_SYNONYMS);
check('Unknown field is reported, not guessed', $m === [] && $u === ['Agriculture / agribusiness']);

// I4: contributor from LastName_FirstName file name
check('Mohamed_Ubah.csv -> "Ubah Mohamed"', contributor_from_filename('Mohamed_Ubah.csv') === 'Ubah Mohamed');
check('Suffixes after the name are ignored', contributor_from_filename('Mohamed_Ubah_Cleaning.csv') === 'Ubah Mohamed');
check('Badly named file -> null', contributor_from_filename('scholarships final.csv') === null);

// I2: real Excel date cells
$xlsx = __DIR__ . '/real_data_test_cases/Mohamed_Ubah_ExcelDates.xlsx';
$file = import_parse($xlsx, basename($xlsx));
$report = (new ScholarshipValidator([], import_lookups(db())))->validateFiles([$file]);
$row = $report['rows'][0];
check('XLSX date cells parse (row status ' . $row['status'] . ')', in_array($row['status'], ['Ready', 'Warning'], true));
check('XLSX deadline = 2027-03-01', $row['cleaned_data']['application_deadline'] === '2027-03-01');
check('XLSX verification date = 2026-10-18', $row['cleaned_data']['verification_date'] === '2026-10-18');
check('Validator adds field_names for commit', ($row['cleaned_data']['field_names'] ?? null) === ['Healthcare & Medicine']);

echo PHP_EOL, $failures ? "$failures check(s) failed." : 'All checks passed.', PHP_EOL;
exit($failures ? 1 : 0);
