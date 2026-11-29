<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/security.php';

$source = file_get_contents(__DIR__ . '/../public/scholarship_detail.php');

function check(string $label, bool $passed): void
{
    echo ($passed ? '[PASS] ' : '[FAIL] ') . $label . PHP_EOL;
    $GLOBALS['failures'] += $passed ? 0 : 1;
}

$failures = 0;

check(
    'Scholarship ID is validated',
    str_contains($source, "positive_int(\$_GET['id'] ?? null)")
);

check(
    'Only active scholarships are retrieved',
    str_contains($source, "s.status = 'Active'")
);

check(
    'Scholarship lookup uses a prepared statement',
    str_contains($source, '$pdo->prepare(')
);

check(
    'Missing or archived scholarships return HTTP 404',
    str_contains($source, 'http_response_code(404)')
);

check(
    'Eligible grades are retrieved',
    str_contains($source, 'scholarship_grades')
);

check(
    'Scholarship categories are retrieved',
    str_contains($source, 'scholarship_categories')
);

check(
    'Fields of study are retrieved',
    str_contains($source, 'scholarship_fields')
);

check(
    'Official links allow only HTTP and HTTPS',
    str_contains($source, 'safe_http_url(')
        && safe_http_url('https://example.test/scholarship') === 'https://example.test/scholarship'
        && safe_http_url('http://example.test') === 'http://example.test'
        && safe_http_url('ftp://example.test') === null
        && safe_http_url('/scholarship') === null
);

check(
    'Verification date is displayed',
    str_contains($source, 'verification_date')
);

if ($failures > 0) {
    echo PHP_EOL . "$failures test(s) failed." . PHP_EOL;
    exit(1);
}

echo PHP_EOL . "All detail-page checks passed." . PHP_EOL;
