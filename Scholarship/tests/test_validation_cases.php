<?php
declare(strict_types=1);

// Uses the real research CSV. Creates labeled test copies, never database records.
if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}

require_once __DIR__ . '/../src/import/scholarship_import.php';

use ScholarshipImport\Template;
use ScholarshipImport\FileReader;
use ScholarshipImport\ScholarshipValidator;
use ScholarshipImport\DuplicateChecker;

$checks = 0;
function verifyCase(bool $ok, string $message): void
{
    global $checks;
    $checks++;
    if (!$ok) throw new RuntimeException('FAIL: ' . $message);
}

function testCopy(array $source, array $changes, string $reason): array
{
    $copy = array_replace($source['raw_data'], $changes);
    $copy['notes'] = 'TEST COPY: ' . $reason
        . ' Deliberate changes are not verified scholarship facts. Original research CSV row '
        . $source['row_number'] . '. Original notes: ' . ($source['raw_data']['notes'] ?? '');
    return $copy;
}

function trackedUrl(string $url): string
{
    $p = parse_url(DuplicateChecker::normalize($url));
    $query = ($p['query'] ?? '') !== '' ? $p['query'] . '&' : '';
    return $p['scheme'] . '://' . strtoupper($p['host'])
        . (isset($p['port']) ? ':' . $p['port'] : '')
        . rtrim($p['path'] ?? '', '/') . '/?'
        . $query . 'utm_source=class-test#apply';
}

function writeCaseCsv(string $path, array $rows): void
{
    $stream = fopen($path, 'wb');
    if ($stream === false) throw new RuntimeException('Cannot write: ' . $path);
    try {
        fwrite($stream, "\xEF\xBB\xBF");
        fputcsv($stream, array_values(Template::FIELDS), ',', '"', '');
        foreach ($rows as $row) {
            $cells = array_map(static fn($key) => $row[$key] ?? '', array_keys(Template::FIELDS));
            if (fputcsv($stream, $cells, ',', '"', '') === false) {
                throw new RuntimeException('Failed to write CSV row.');
            }
        }
    } finally {
        fclose($stream);
    }
}

try {
    $input = __DIR__ . '/Mohamed_Ubah.csv';
    if (!is_file($input)) throw new RuntimeException('Place your real Mohamed_Ubah.csv in tests first.');
    $beforeHash = hash_file('sha256', $input);
    $source = FileReader::csv($input);
    $baseline = (new ScholarshipValidator())->validateFiles([$source]);
    verifyCase($baseline['total_rows'] === 20, 'Research CSV contains 20 rows.');
    verifyCase($baseline['counts']['Error'] === 0, 'Research CSV has no blocking errors before test alterations.');
    verifyCase($baseline['counts']['Duplicate'] === 0, 'Research CSV has unique URLs before test alterations.');

    // Start with an Ohio-only row so the full-state-name test preserves its scope.
    $sources = $source['rows'];
    $ohio = null;
    foreach ($baseline['rows'] as $index => $row) {
        if (($row['cleaned_data']['state_code'] ?? '') === 'OH') { $ohio = $index; break; }
    }
    verifyCase($ohio !== null, 'An Ohio record is available for the state-name test.');
    if ($ohio !== 0) [$sources[0], $sources[$ohio]] = [$sources[$ohio], $sources[0]];

    $all = [];
    foreach ($sources as $row) $all[] = testCopy($row, [], 'Unaltered research fields; test label added.');
    $a = array_slice($all, 0, 7);
    $b = array_slice($all, 7, 7);
    $c = array_slice($all, 14, 6);
    $expectedName = Template::text($sources[0]['raw_data']['scholarship_name']);
    $a[0] = testCopy($sources[0], [
        'scholarship_name' => " \u{00A0}" . $expectedName . "\u{00A0} ",
        'award_amount' => '$1,000', 'state_region' => 'Ohio',
    ], 'Added surrounding spaces/NBSP, formatted test amount, and full state name.');
    $a[1] = testCopy($sources[1], ['official_url' => ''], 'Removed official URL to test rejection.');
    $a[2] = testCopy($sources[2], ['application_deadline' => '2026-02-30'], 'Impossible calendar date.');
    $a[3] = testCopy($sources[3], [
        'state_region' => 'Ohio; Indiana', 'residency_requirement' => 'Residents of Ohio or Indiana',
        'national_vs_local' => 'State/Local',
    ], 'SIMULATED regional eligibility only: Ohio/Indiana must classify as National.');
    $a[4] = testCopy($sources[4], ['grade_levels' => '9-12', 'middle_high_both' => 'High School'], 'Grade range expansion.');
    $a[5] = testCopy($sources[5], ['application_open_date' => '2026-10-01', 'application_deadline' => '02/01/2027'], 'U.S. date format.');
    $a[6] = testCopy($sources[6], ['essay_required' => ' y ', 'recommendation_required' => 'FALSE', 'financial_need_required' => 'Unknown'], 'Yes/No/Unknown normalization.');
    $duplicate = $a[0];
    $duplicate['official_url'] = trackedUrl($a[0]['official_url']);
    $duplicate['notes'] .= ' Added duplicate URL variant with uppercase host, trailing slash and tracking.';
    $a[] = $duplicate;

    $b[0] = testCopy($sources[7], ['application_deadline' => ''], 'Missing optional deadline.');
    $b[1] = testCopy($sources[8], ['official_url' => 'not-a-url'], 'Malformed official URL.');
    $b[2] = testCopy($sources[9], ['award_amount' => '$1,500 - $2,000'], 'Money range parsing.');
    $b[3] = testCopy($sources[10], ['grade_levels' => '12-9'], 'Reversed grade range.');
    $b[] = $duplicate; // Same normalized URL in a different file.
    $c[1] = testCopy($sources[15], ['award_amount' => 'Unknown'], 'Unknown money must remain null, not zero.');
    $c[2] = testCopy($sources[16], ['application_deadline' => 'Rolling'], 'Rolling deadline has no fixed date.');
    $c[3] = testCopy($sources[17], ['financial_need_required' => 'Maybe'], 'Unclear choice becomes Unknown with a warning.');

    $folder = __DIR__ . '/real_data_test_cases';
    if (!is_dir($folder) && !mkdir($folder, 0775, true)) throw new RuntimeException('Cannot create test folder.');
    $names = ['Mohamed_Ubah_Cleaning.csv', 'Mohamed_Ubah_Duplicates.csv', 'Mohamed_Ubah_Review.csv'];
    $files = [];
    foreach ([$a, $b, $c] as $i => $rows) {
        writeCaseCsv($folder . '/' . $names[$i], $rows);
        $files[] = FileReader::csv($folder . '/' . $names[$i]);
    }

    // Mock the result of Hassan's database query, using an actual source URL.
    // Duplicates are matched on name + official URL (FP8), so the mock needs both.
    $live = [['scholarship_id' => 999, 'official_url' => $c[0]['official_url'], 'scholarship_name' => $c[0]['scholarship_name']]];
    $report = (new ScholarshipValidator($live))->validateFiles($files);
    $byFile = [[], [], []];
    $offset = 0;
    foreach ([$a, $b, $c] as $i => $rows) {
        $byFile[$i] = array_slice($report['rows'], $offset, count($rows));
        $offset += count($rows);
    }
    [$ar, $br, $cr] = $byFile;
    verifyCase($report['total_rows'] === 22, '20 source records plus two deliberate duplicate rows.');
    verifyCase($ar[0]['cleaned_data']['scholarship_name'] === $expectedName, 'Whitespace and NBSP removed.');
    verifyCase($ar[0]['cleaned_data']['award_min'] === 1000.0 && $ar[0]['cleaned_data']['award_max'] === 1000.0, '$1,000 becomes numeric 1000.');
    verifyCase($ar[0]['cleaned_data']['state_code'] === 'OH', 'Ohio becomes OH.');
    verifyCase($ar[1]['status'] === 'Error', 'Missing URL blocks import.');
    verifyCase($ar[2]['status'] === 'Error', 'Impossible date blocks import.');
    verifyCase($ar[3]['cleaned_data']['national_vs_local'] === 'National', 'Ohio/Indiana regional test is National.');
    verifyCase($ar[4]['cleaned_data']['grade_levels'] === [9, 10, 11, 12], '9-12 splits into individual grades.');
    verifyCase($ar[5]['cleaned_data']['application_deadline'] === '2027-02-01', 'U.S. date becomes ISO date.');
    verifyCase($ar[6]['cleaned_data']['essay_required'] === 'Yes' && $ar[6]['cleaned_data']['recommendation_required'] === 'No' && $ar[6]['cleaned_data']['financial_need_required'] === 'Unknown', 'Yes/No/Unknown choices normalize.');
    verifyCase($ar[7]['status'] === 'Duplicate' && $ar[7]['duplicate_of']['row_number'] === 2, 'Within-file URL duplicate identifies its first row.');
    verifyCase($br[0]['status'] === 'Warning' && $br[0]['importable'], 'Missing optional deadline is an importable warning.');
    verifyCase($br[1]['status'] === 'Error', 'Malformed URL blocks import.');
    verifyCase($br[2]['cleaned_data']['award_min'] === 1500.0 && $br[2]['cleaned_data']['award_max'] === 2000.0, 'Money range parses.');
    verifyCase($br[3]['status'] === 'Error', 'Reversed grade range blocks import.');
    verifyCase($br[7]['status'] === 'Duplicate' && $br[7]['duplicate_of']['file_name'] === $names[0], 'Across-file duplicate identifies its first file.');
    verifyCase($cr[0]['status'] === 'Duplicate' && $cr[0]['duplicate_of']['scholarship_id'] === 999, 'Supplied existing-record URL blocks a duplicate.');
    verifyCase($cr[1]['status'] === 'Warning' && $cr[1]['cleaned_data']['award_min'] === null, 'Unknown money is null and flagged.');
    verifyCase($cr[2]['cleaned_data']['rolling_deadline'] && $cr[2]['cleaned_data']['application_deadline'] === null, 'Rolling deadline is separate from fixed date.');
    verifyCase($cr[3]['status'] === 'Warning' && $cr[3]['cleaned_data']['financial_need_required'] === 'Unknown', 'Unclear choice is Unknown and flagged.');
    verifyCase($report['counts']['Error'] === 4, 'Exactly four deliberate error rows.');
    verifyCase($report['counts']['Duplicate'] === 3, 'Exactly three deliberate duplicate rows.');
    verifyCase($report['importable_rows'] === 15, 'Only the remaining 15 Ready/Warning rows can import.');
    foreach ($report['rows'] as $row) {
        verifyCase($row['importable'] === in_array($row['status'], ['Ready', 'Warning'], true), 'Import flag matches status.');
        verifyCase($row['status'] === 'Ready' || count($row['issues']) > 0, 'Every flagged row has reasons.');
    }
    verifyCase(hash_file('sha256', $input) === $beforeHash, 'Original research CSV is unchanged.');

    $report['test_context'] = [
        'source_file' => basename($input), 'source_sha256' => $beforeHash,
        'source_rows' => 20, 'test_file_row_counts' => [8, 8, 6],
        'note' => 'Test copies of real research, with labeled alterations. Regional eligibility is simulated. Live record is mocked; no MySQL connection.',
    ];
    $output = $folder . '/validation_cases_report.json';
    if (file_put_contents($output, json_encode($report, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR)) === false) {
        throw new RuntimeException('Cannot write test report.');
    }
    file_put_contents($folder . '/mock_live_records.json', json_encode($live, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR));
    echo "PASS: {$checks} checks.", PHP_EOL;
    echo 'Source rows: 20; test rows: 22 (including two added duplicates).', PHP_EOL;
    foreach ($report['counts'] as $status => $count) echo $status, ': ', $count, PHP_EOL;
    echo 'Importable: ', $report['importable_rows'], PHP_EOL;
    echo 'Original Mohamed_Ubah.csv unchanged.', PHP_EOL;
    echo 'Report: ', $output, PHP_EOL;
} catch (Throwable $e) {
    fwrite(STDERR, $e->getMessage() . PHP_EOL);
    exit(1);
}
