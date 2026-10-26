<?php
declare(strict_types=1);

if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}

require_once __DIR__ . '/../src/import/scholarship_import.php';

use ScholarshipImport\FileReader;
use ScholarshipImport\ScholarshipValidator;

try {
    $csvPath = __DIR__ . '/Mohamed_Ubah.csv';

    if (!is_file($csvPath)) {
        throw new RuntimeException(
            'Mohamed_Ubah.csv was not found in the tests folder.'
        );
    }

    $file = FileReader::csv($csvPath);

    $validator = new ScholarshipValidator([]);
    $report = $validator->validateFiles([$file]);

    $json = json_encode(
        $report,
        JSON_PRETTY_PRINT
            | JSON_UNESCAPED_SLASHES
            | JSON_THROW_ON_ERROR
    );

    $reportPath = __DIR__ . '/validation_report.json';

    if (file_put_contents($reportPath, $json) === false) {
        throw new RuntimeException('Could not save the report.');
    }

    echo 'Total rows: ', $report['total_rows'], PHP_EOL;

    foreach ($report['counts'] as $status => $count) {
        echo $status, ': ', $count, PHP_EOL;
    }

    echo 'Report saved to: ', $reportPath, PHP_EOL;
} catch (Throwable $error) {
    fwrite(STDERR, 'Error: ' . $error->getMessage() . PHP_EOL);
    exit(1);
}