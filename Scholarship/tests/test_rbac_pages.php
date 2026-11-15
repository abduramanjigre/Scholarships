<?php

$pages = [
    'admin_audit_log.php',
    'admin_coverage_report.php',
    'admin_dashboard.php',
    'admin_data_quality.php',
    'admin_providers.php',
    'admin_scholarships.php',
    'download_template.php',
    'export_scholarships.php',
    'import.php',
    'import_history.php',
    'import_validation.php',
    'scholarship_edit.php',
];

$passed = 0;
$failed = 0;

foreach ($pages as $page) {
    $path = __DIR__ . '/../public/' . $page;
    $source = is_file($path) ? file_get_contents($path) : false;
    $ok = $source !== false && (strpos($source, 'require_role(') !== false || strpos($source, 'sa_gate(') !== false);

    echo ($ok ? '[PASS] ' : '[FAIL] ') . $page . PHP_EOL;

    $ok ? $passed++ : $failed++;
}

echo PHP_EOL . "Passed: $passed | Failed: $failed" . PHP_EOL;

exit($failed > 0 ? 1 : 0);
