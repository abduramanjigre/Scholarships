<?php
require_once __DIR__ . '/../includes/app.php';
require_once __DIR__ . '/../includes/search_logger.php';
require_once __DIR__ . '/../includes/profile_bookmarks.php';

// Students and parents with at least one profile get a Save button on each card.
$bookmarkProfiles = bookmark_profiles($pdo);

$stateId = positive_int($_GET['state'] ?? null);
$gradeId = positive_int($_GET['grade'] ?? null);
$fieldId = positive_int($_GET['field'] ?? null);
$keyword = is_string($_GET['q'] ?? null) ? trim($_GET['q']) : '';
$sort = $_GET['sort'] ?? 'deadline';
$showExpired = ($_GET['expired'] ?? '') === 'show';

$states = $pdo->query("SELECT state_id, state_name FROM states WHERE state_code <> 'National' ORDER BY state_name")->fetchAll();
$grades = $pdo->query('SELECT grade_level_id, grade_number FROM grade_levels ORDER BY grade_number')->fetchAll();
$fields = $pdo->query('SELECT field_id, field_name FROM fields_of_study ORDER BY field_name')->fetchAll();

$where = ["s.status = 'Active'"];
$params = [];
// Hide scholarships whose deadline has passed unless the visitor asks to see them (FR-SRCH-06).
if (!$showExpired) {
    $where[] = '(s.rolling_deadline = 1 OR s.application_deadline IS NULL OR s.application_deadline >= CURRENT_DATE)';
}
if ($stateId) {
    $where[] = "(s.state_id = :state_id OR EXISTS (SELECT 1 FROM states ns WHERE ns.state_id = s.state_id AND ns.state_code = 'National'))";
    $params[':state_id'] = $stateId;
}
if ($gradeId) {
    $where[] = 'EXISTS (SELECT 1 FROM scholarship_grades sg WHERE sg.scholarship_id = s.scholarship_id AND sg.grade_level_id = :grade_id)';
    $params[':grade_id'] = $gradeId;
}
if ($fieldId) {
    // Scholarships open to any field ("General/Undecided") match every field search.
    $where[] = "EXISTS (SELECT 1 FROM scholarship_fields sf JOIN fields_of_study fs ON fs.field_id = sf.field_id
                        WHERE sf.scholarship_id = s.scholarship_id AND (sf.field_id = :field_id OR fs.field_name = 'General/Undecided'))";
    $params[':field_id'] = $fieldId;
}
if ($keyword !== '') {
    $where[] = '(s.scholarship_name LIKE :name_keyword OR p.provider_name LIKE :provider_keyword OR s.other_eligibility_requirements LIKE :eligibility_keyword OR s.notes LIKE :notes_keyword)';
    $pattern = '%' . addcslashes($keyword, '%_\\') . '%';
    $params += [':name_keyword' => $pattern, ':provider_keyword' => $pattern, ':eligibility_keyword' => $pattern, ':notes_keyword' => $pattern];
}
$orderBy = match ($sort) {
    'deadline' => 's.application_deadline IS NULL, s.application_deadline ASC, s.scholarship_name ASC',
    'award_high' => 'COALESCE(s.award_max, s.award_min, 0) DESC, s.scholarship_name ASC',
    'name' => 's.scholarship_name ASC',
    default => 's.application_deadline IS NULL, s.application_deadline ASC, s.scholarship_name ASC',
};

$sql = 'SELECT s.scholarship_id, s.scholarship_name, s.award_min, s.award_max, s.application_deadline,
               s.rolling_deadline, s.official_url, s.minimum_gpa, s.other_eligibility_requirements,
               p.provider_name, st.state_name
        FROM scholarships s
        JOIN providers p ON p.provider_id = s.provider_id
        JOIN states st ON st.state_id = s.state_id
        WHERE ' . implode(' AND ', $where) . '
        ORDER BY ' . $orderBy . '
        LIMIT 100';
$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$scholarships = $stmt->fetchAll();

log_anonymous_search($pdo, $stateId, $gradeId, $fieldId);

$pageTitle = 'Scholarships';
require __DIR__ . '/../includes/header.php';
require __DIR__ . '/../includes/nav.php';
require __DIR__ . '/../includes/dev_banner.php';
?>
<header class="page-hero"><div class="container"><h1 class="fw-bold mb-2">Scholarships</h1><p class="lead mb-0">Search active opportunities and verify details with the official provider.</p></div></header>
<main id="main-content" class="container py-5">
    <form class="search-panel mb-4" method="get" action="scholarships.php">
        <div class="row g-3 align-items-end">
            <div class="col-lg-3 col-md-6"><label class="form-label" for="q">Keyword</label><input class="form-control" id="q" name="q" value="<?= e($keyword) ?>" placeholder="Name, provider or notes"></div>
            <div class="col-lg-2 col-md-6"><label class="form-label" for="state">State</label><select class="form-select" id="state" name="state"><option value="">Any state</option><?php foreach ($states as $state): ?><option value="<?= (int)$state['state_id'] ?>" <?= $stateId === (int)$state['state_id'] ? 'selected' : '' ?>><?= e($state['state_name']) ?></option><?php endforeach; ?></select></div>
            <div class="col-lg-2 col-md-6"><label class="form-label" for="grade">Grade</label><select class="form-select" id="grade" name="grade"><option value="">Any grade</option><?php foreach ($grades as $grade): ?><option value="<?= (int)$grade['grade_level_id'] ?>" <?= $gradeId === (int)$grade['grade_level_id'] ? 'selected' : '' ?>>Grade <?= (int)$grade['grade_number'] ?></option><?php endforeach; ?></select></div>
            <div class="col-lg-2 col-md-6"><label class="form-label" for="field">Field</label><select class="form-select" id="field" name="field"><option value="">Any field</option><?php foreach ($fields as $field): ?><option value="<?= (int)$field['field_id'] ?>" <?= $fieldId === (int)$field['field_id'] ? 'selected' : '' ?>><?= e($field['field_name']) ?></option><?php endforeach; ?></select></div>
            <div class="col-lg-2 col-md-6"><label class="form-label" for="sort">Sort</label><select class="form-select" id="sort" name="sort"><option value="deadline" <?= $sort === 'deadline' ? 'selected' : '' ?>>Soonest deadline</option><option value="name" <?= $sort === 'name' ? 'selected' : '' ?>>Name</option><option value="award_high" <?= $sort === 'award_high' ? 'selected' : '' ?>>Highest award</option></select></div>
            <div class="col-lg-1 col-md-6"><button class="btn btn-primary w-100" type="submit">Search</button></div>
        </div>
        <div class="mt-3 d-flex flex-wrap gap-3 align-items-center">
            <div class="form-check mb-0"><input class="form-check-input" type="checkbox" id="expired" name="expired" value="show" <?= $showExpired ? 'checked' : '' ?>><label class="form-check-label" for="expired">Show scholarships whose deadline has passed</label></div>
            <a href="scholarships.php">Clear filters</a>
        </div>
    </form>

    <?php require __DIR__ . '/../includes/bookmark_picker.php'; ?>

    <div class="d-flex justify-content-between align-items-center mb-3"><h2 class="h4 mb-0">Results</h2><span class="text-muted"><?= count($scholarships) ?> found</span></div>
    <?php if (!$scholarships): ?>
        <div class="alert alert-info">No scholarships matched those filters. Try clearing one or more filters.</div>
    <?php else: ?>
        <div class="row g-4">
        <?php foreach ($scholarships as $scholarship): ?>
            <div class="col-lg-6"><article class="card scholarship-card"><div class="card-body p-4">
                <div class="d-flex justify-content-between gap-3 align-items-start"><h3 class="h5 card-title mb-2"><?= e($scholarship['scholarship_name']) ?></h3><span class="badge-soft"><?= e($scholarship['state_name']) ?></span></div>
                <p class="text-muted mb-3"><?= e($scholarship['provider_name']) ?></p>
                <div class="row g-2 mb-3"><div class="col-sm-6"><strong>Award:</strong> <?= e(money_value($scholarship['award_min'], $scholarship['award_max'])) ?></div><div class="col-sm-6"><strong>Deadline:</strong> <?= e(deadline_value($scholarship['application_deadline'], $scholarship['rolling_deadline'])) ?></div></div>
                <?php if ($scholarship['minimum_gpa'] !== null): ?><p class="mb-2"><strong>Minimum GPA:</strong> <?= e(rtrim(rtrim(number_format((float)$scholarship['minimum_gpa'], 2), '0'), '.')) ?></p><?php endif; ?>
                <?php if (!empty($scholarship['other_eligibility_requirements'])): ?><p class="small text-muted"><?= e($scholarship['other_eligibility_requirements']) ?></p><?php endif; ?>
                <div class="d-flex flex-wrap gap-2">
                <?php if (($officialUrl = safe_http_url($scholarship['official_url'])) !== null): ?>
                    <a class="btn btn-outline-primary" href="<?= e($officialUrl) ?>" target="_blank" rel="noopener noreferrer">Official Scholarship Page</a>
                <?php endif; ?>
                <?php if ($bookmarkProfiles): ?>
                    <button type="button" class="btn btn-primary" data-bookmark-id="<?= (int)$scholarship['scholarship_id'] ?>">Save scholarship</button>
                <?php endif; ?>
                </div>
            </div></article></div>
        <?php endforeach; ?>
        </div>
    <?php endif; ?>
</main>
<?php require __DIR__ . '/../includes/footer.php'; ?>
