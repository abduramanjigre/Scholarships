<?php
/**
 * Iteration 6: State and National Scholarship Coverage Report.
 * Shows active scholarship counts, including states and themes with zero records.
 */
require_once __DIR__ . '/../includes/app.php';
require_role(['Administrator', 'Super-admin']);

$pageTitle = 'Scholarship Coverage Report';

// Get scholarship counts for all 50 states.
// The special National row is excluded from the state report.
$stateSql = "
    SELECT
        st.state_code,
        st.state_name,
        COUNT(s.scholarship_id) AS scholarship_count
    FROM states st
    LEFT JOIN scholarships s
        ON s.state_id = st.state_id
        AND s.status = 'Active'
        AND s.national_vs_local = 'State/Local'
    WHERE st.state_code <> 'National'
    GROUP BY st.state_id, st.state_code, st.state_name
    ORDER BY st.state_name
";

$states = $pdo->query($stateSql)->fetchAll(PDO::FETCH_ASSOC);

// Get scholarship counts for all national themes.
// LEFT JOIN ensures themes with zero scholarships are included.
$themeSql = "
    SELECT
        nt.national_theme_id,
        nt.theme_name,
        COUNT(s.scholarship_id) AS scholarship_count
    FROM national_themes nt
    LEFT JOIN scholarships s
        ON s.national_theme_id = nt.national_theme_id
        AND s.status = 'Active'
        AND s.national_vs_local = 'National'
    GROUP BY nt.national_theme_id, nt.theme_name
    ORDER BY nt.theme_name
";

$themes = $pdo->query($themeSql)->fetchAll(PDO::FETCH_ASSOC);

// Count active national scholarships that have no assigned theme.
$unassignedSql = "
    SELECT COUNT(*)
    FROM scholarships
    WHERE status = 'Active'
      AND national_vs_local = 'National'
      AND national_theme_id IS NULL
";

$unassignedThemes = (int) $pdo->query($unassignedSql)->fetchColumn();

// Calculate report totals.
$stateTotal = array_sum(array_column($states, 'scholarship_count'));
$themeTotal = array_sum(array_column($themes, 'scholarship_count'));
$stateGaps = count(array_filter($states, fn($s) => (int)$s['scholarship_count'] === 0));
$themeGaps = count(array_filter($themes, fn($t) => (int)$t['scholarship_count'] === 0));

require __DIR__ . '/../includes/header.php';
require __DIR__ . '/../includes/nav.php';
?>

<main class="container py-4 coverage-report">
    <div class="d-flex flex-wrap justify-content-between align-items-center mb-4">
        <div>
            <h1>Scholarship Coverage Report</h1>
            <p class="text-muted mb-0">
                Active scholarship coverage across states and national themes.
            </p>
        </div>
        <span class="badge bg-secondary">Iteration 6</span>
    </div>

    <!-- Summary cards -->
    <div class="row g-3 mb-4">
        <div class="col-md-3">
            <div class="card h-100">
                <div class="card-body">
                    <h2 class="h6 text-muted">State Scholarships</h2>
                    <p class="display-6 mb-0"><?= number_format($stateTotal) ?></p>
                    <small class="text-muted">Across 50 states</small>
                </div>
            </div>
        </div>

        <div class="col-md-3">
            <div class="card h-100">
                <div class="card-body">
                    <h2 class="h6 text-muted">National Scholarships</h2>
                    <p class="display-6 mb-0">
                        <?= number_format($themeTotal + $unassignedThemes) ?>
                    </p>
                    <small class="text-muted">Including unassigned themes</small>
                </div>
            </div>
        </div>

        <div class="col-md-3">
            <div class="card h-100">
                <div class="card-body">
                    <h2 class="h6 text-muted">States With No Coverage</h2>
                    <p class="display-6 mb-0"><?= number_format($stateGaps) ?></p>
                    <small class="text-muted">Out of 50 states</small>
                </div>
            </div>
        </div>

        <div class="col-md-3">
            <div class="card h-100">
                <div class="card-body">
                    <h2 class="h6 text-muted">Themes With No Coverage</h2>
                    <p class="display-6 mb-0"><?= number_format($themeGaps) ?></p>
                    <small class="text-muted">Out of <?= count($themes) ?> themes</small>
                </div>
            </div>
        </div>
    </div>

    <!-- State coverage -->
    <section class="card mb-4">
        <div class="card-body">
            <h2 class="h4">State Coverage</h2>
            <p class="text-muted">
                Active state and local scholarships grouped by state.
                States with zero scholarships are highlighted.
            </p>

            <div class="table-responsive">
                <table class="table table-striped table-hover align-middle">
                    <thead>
                        <tr>
                            <th scope="col">State</th>
                            <th scope="col">State Code</th>
                            <th scope="col">Active Scholarships</th>
                            <th scope="col">Coverage</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($states as $state): ?>
                            <?php $count = (int)$state['scholarship_count']; ?>
                            <tr>
                                <td><?= e($state['state_name']) ?></td>
                                <td><?= e($state['state_code']) ?></td>
                                <td><?= number_format($count) ?></td>
                                <td>
                                    <?php if ($count === 0): ?>
                                        <span class="badge bg-warning text-dark">No coverage</span>
                                    <?php else: ?>
                                        <span class="badge bg-success">Has coverage</span>
                                    <?php endif; ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </section>

    <!-- National theme coverage -->
    <section class="card mb-4">
        <div class="card-body">
            <h2 class="h4">National Theme Coverage</h2>
            <p class="text-muted">
                Active national scholarships grouped by their assigned theme.
                Themes with zero scholarships are highlighted.
            </p>

            <div class="table-responsive">
                <table class="table table-striped table-hover align-middle">
                    <thead>
                        <tr>
                            <th scope="col">National Theme</th>
                            <th scope="col">Active Scholarships</th>
                            <th scope="col">Coverage</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($themes as $theme): ?>
                            <?php $count = (int)$theme['scholarship_count']; ?>
                            <tr>
                                <td><?= e($theme['theme_name']) ?></td>
                                <td><?= number_format($count) ?></td>
                                <td>
                                    <?php if ($count === 0): ?>
                                        <span class="badge bg-warning text-dark">No coverage</span>
                                    <?php else: ?>
                                        <span class="badge bg-success">Has coverage</span>
                                    <?php endif; ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>

            <div class="alert alert-warning mt-3 mb-0">
                <strong>Unassigned national themes:</strong>
                <?= number_format($unassignedThemes) ?>
                active national scholarship(s) have not been assigned a theme.
            </div>
        </div>
    </section>
</main>

<?php require __DIR__ . '/../includes/footer.php'; ?>
