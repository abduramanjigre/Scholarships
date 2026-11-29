<?php
$scope = 's.status = :status';
if (!$dashboardIsAdmin) {
    $scope .= ' AND (s.rolling_deadline = 1 OR s.application_deadline IS NULL
                     OR s.application_deadline >= CURRENT_DATE)';
}

$fetchDashboardRows = static function (string $sql) use ($pdo): array {
    $statement = $pdo->prepare($sql);
    $statement->execute(['status' => 'Active']);
    return $statement->fetchAll();
};

$state = "CASE WHEN s.national_vs_local = 'National' OR st.state_code = 'National'
               THEN 'National' ELSE st.state_name END";
$award = 'COALESCE(s.award_max, s.award_min)';
$awardBand = "CASE WHEN $award IS NULL THEN 5
                   WHEN $award < 1000 THEN 1
                   WHEN $award < 5000 THEN 2
                   WHEN $award < 10000 THEN 3
                   ELSE 4 END";
$month = 'CASE WHEN s.rolling_deadline = 1 THEN 13 ELSE COALESCE(NULLIF(MONTH(s.application_deadline), 0), 14) END';
$awardLabels = [1 => 'Under $1,000', 2 => '$1,000–under $5,000', 3 => '$5,000–under $10,000',
    4 => '$10,000 or more', 5 => 'Amount unspecified'];
$monthLabels = [1 => 'January', 2 => 'February', 3 => 'March', 4 => 'April',
    5 => 'May', 6 => 'June', 7 => 'July', 8 => 'August', 9 => 'September', 10 => 'October',
    11 => 'November', 12 => 'December', 13 => 'Rolling', 14 => 'Date unspecified'];

$loadFailed = false;
try {
    $summary = $fetchDashboardRows("
        SELECT COUNT(*) AS scholarship_count, SUM($award) AS award_total,
               COUNT(DISTINCT CASE WHEN $state <> 'National' THEN st.state_id END) AS state_count,
               COUNT(CASE WHEN s.middle_high_both IN ('Middle School', 'Both') THEN 1 END) AS middle_count
        FROM scholarships s JOIN states st ON st.state_id = s.state_id
        WHERE $scope
    ")[0];

    $cards = [
        'Total scholarships' => number_format((int) $summary['scholarship_count']),
        'Total listed award dollars' => $summary['award_total'] === null
            ? 'No amounts listed' : '$' . number_format((float) $summary['award_total'], 2),
        'States covered' => number_format((int) $summary['state_count']),
        'Open to middle school students' => number_format((int) $summary['middle_count']),
    ];

    $charts = [
        'Scholarships by state' => $fetchDashboardRows("
            SELECT $state AS label, COUNT(*) AS total
            FROM scholarships s JOIN states st ON st.state_id = s.state_id
            WHERE $scope GROUP BY label ORDER BY label
        "),
        'Award amount distribution' => $fetchDashboardRows("
            SELECT $awardBand AS label, COUNT(*) AS total
            FROM scholarships s WHERE $scope GROUP BY label ORDER BY label
        "),
        'Deadlines by month' => $fetchDashboardRows("
            SELECT $month AS label, COUNT(*) AS total
            FROM scholarships s WHERE $scope GROUP BY label ORDER BY label
        "),
        'Scholarships by category' => $fetchDashboardRows("
            SELECT COALESCE(c.category_name, 'Uncategorized') AS label,
                   COUNT(DISTINCT s.scholarship_id) AS total
            FROM scholarships s
            LEFT JOIN scholarship_categories sc ON sc.scholarship_id = s.scholarship_id
            LEFT JOIN categories c ON c.category_id = sc.category_id
            WHERE $scope GROUP BY label ORDER BY total DESC, label
        "),
        'Scholarships by field of study' => $fetchDashboardRows("
            SELECT COALESCE(f.field_name, 'Field unspecified') AS label,
                   COUNT(DISTINCT s.scholarship_id) AS total
            FROM scholarships s
            LEFT JOIN scholarship_fields sf ON sf.scholarship_id = s.scholarship_id
            LEFT JOIN fields_of_study f ON f.field_id = sf.field_id
            WHERE $scope GROUP BY label ORDER BY total DESC, label
        "),
        'Scholarships by school level' => $fetchDashboardRows("
            SELECT s.middle_high_both AS label, COUNT(*) AS total
            FROM scholarships s WHERE $scope GROUP BY label ORDER BY label
        "),
    ];

    foreach ($charts['Award amount distribution'] as &$row) {
        $row['label'] = $awardLabels[$row['label']];
    }
    unset($row);
    foreach ($charts['Deadlines by month'] as &$row) {
        $row['label'] = $monthLabels[$row['label']];
    }
    unset($row);
} catch (PDOException $exception) {
    error_log('Scholarship dashboard query failed: ' . $exception->getMessage());
    http_response_code(500);
    $loadFailed = true;
}

$pageScriptFile = 'assets/scholarship_dashboard.js';
require __DIR__ . '/header.php';
if ($dashboardIsAdmin) {
    require __DIR__ . '/dev_banner.php';
}
require __DIR__ . '/nav.php';
?>

<main id="main-content" class="container py-4">
    <h1><?= e($pageTitle) ?></h1>
    <p class="text-muted">
        <?php if ($dashboardIsAdmin): ?>
            All active records, including scholarships with past deadlines.
        <?php else: ?>
            Active scholarships with upcoming, rolling, or unspecified deadlines.
        <?php endif; ?>
    </p>
    <?php if ($loadFailed): ?>
        <p class="alert alert-danger" role="alert">Scholarship statistics are unavailable. Please try again later.</p>
    <?php else: ?>
        <div class="row row-cols-1 row-cols-sm-2 row-cols-lg-4 g-3 mb-3">
            <?php foreach ($cards as $label => $value): ?>
                <div class="col">
                    <section class="card h-100">
                        <div class="card-body">
                            <h2 class="h6 text-muted"><?= e($label) ?></h2>
                            <p class="fs-3 fw-semibold mb-0 text-break"><?= e($value) ?></p>
                        </div>
                    </section>
                </div>
            <?php endforeach; ?>
        </div>
        <p class="small text-muted">
            Award totals and ranges use one listed amount per scholarship: the maximum when available,
            otherwise the minimum. Missing amounts are excluded from the dollar total.
            National listings have their own group and are excluded from the state count.
        </p>
        <?php if ((int) $summary['scholarship_count'] === 0): ?>
            <p class="alert alert-info">There are no scholarships in this view yet.</p>
        <?php else: ?>
            <p class="small text-muted">
                Deadline months combine all years. A scholarship may appear under multiple categories or fields.
            </p>
            <div class="row row-cols-1 row-cols-xl-2 g-3">
                <?php foreach ($charts as $title => $rows): ?>
                    <div class="col">
                        <section class="card h-100">
                            <div class="card-body" data-scholarship-chart>
                                <h2 class="h5"><?= e($title) ?></h2>
                                <div class="position-relative mb-3" hidden><canvas aria-hidden="true"></canvas></div>
                                <details>
                                    <summary>View counts</summary>
                                    <table class="table table-sm mt-2">
                                        <thead><tr><th scope="col">Group</th><th scope="col">Scholarships</th></tr></thead>
                                        <tbody>
                                            <?php foreach ($rows as $row): ?>
                                                <tr>
                                                    <th scope="row" class="fw-normal text-break"><?= e((string) $row['label']) ?></th>
                                                    <td><?= e(number_format((int) $row['total'])) ?></td>
                                                </tr>
                                            <?php endforeach; ?>
                                        </tbody>
                                    </table>
                                </details>
                            </div>
                        </section>
                    </div>
                <?php endforeach; ?>
            </div>
            <script src="https://cdn.jsdelivr.net/npm/chart.js@4.5.1/dist/chart.umd.min.js"></script>
        <?php endif; ?>
    <?php endif; ?>
    <?php if ($dashboardIsAdmin) require __DIR__ . '/admin_usage_section.php'; ?>
</main>

<?php require __DIR__ . '/footer.php'; ?>
