<?php
require_once __DIR__ . '/../includes/app.php';
require_once __DIR__ . '/../includes/profile_bookmarks.php';

$bookmarkProfiles = bookmark_profiles($pdo);
$states = $pdo->query("SELECT state_id AS id, state_name AS label FROM states WHERE state_code <> 'National' ORDER BY state_name")->fetchAll();
$options = reference_options($pdo);
$selects = [
    'state' => ['State', $states],
    'grade' => ['Grade Level', array_map(fn($grade) => ['id' => $grade['id'], 'label' => 'Grade ' . $grade['label']], $options['grade_levels'])],
    'field' => ['Field of Study', $options['fields_of_study']],
    'category' => ['Category', $options['categories']],
];
$value = static fn(string $name): string => is_string($_GET[$name] ?? null) ? $_GET[$name] : '';
$pageTitle = 'Search Scholarships';
$pageStylesheet = 'assets/scholarship_search.css';
$pageScriptFile = 'assets/scholarship_search.js';
require __DIR__ . '/../includes/header.php';
require __DIR__ . '/../includes/nav.php';
require __DIR__ . '/../includes/dev_banner.php';
?>
<header class="page-hero">
    <div class="container">
        <h1 class="fw-bold">Search Scholarships</h1>
        <p class="mb-0">Find opportunities for your state, grade level, and interests.</p>
    </div>
</header>
<main id="main-content" class="container py-5 scholarship-search">
    <form id="scholarship-search" class="search-panel mb-4" action="search.php" method="get" data-api="search_api.php">
        <h2 class="h4">Find your match</h2>
        <p class="text-muted">Choose any combination of filters. State searches include national scholarships; field searches include general opportunities. Expired and archived scholarships are excluded.</p>
        <div class="row g-3">
            <?php foreach (array_slice($selects, 0, 3, true) as $name => [$label, $items]): ?>
            <div class="col-md-4">
                <label class="form-label" for="<?= e($name) ?>"><?= e($label) ?></label>
                <select class="form-select" id="<?= e($name) ?>" name="<?= e($name) ?>">
                    <option value="">Any <?= e(strtolower($label)) ?></option>
                    <?php foreach ($items as $item): ?>
                    <option value="<?= (int)$item['id'] ?>" <?= $value($name) === (string)$item['id'] ? 'selected' : '' ?>><?= e($item['label']) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <?php endforeach; ?>
            <div class="col-12">
                <label for="q" class="form-label">Scholarship or provider name</label>
                <input type="search" class="form-control" id="q" name="q" value="<?= e($value('q')) ?>" placeholder="Search by keyword">
            </div>
        </div>
        <details class="mt-3" id="additional-filters">
            <summary class="fw-semibold">Additional filters</summary>
            <div class="row g-3 mt-1">
                <div class="col-md-4">
                    <label for="category" class="form-label">Category</label>
                    <select class="form-select" id="category" name="category">
                        <option value="">All categories</option>
                        <?php foreach ($options['categories'] as $category): ?>
                        <option value="<?= (int)$category['id'] ?>" <?= $value('category') === (string)$category['id'] ? 'selected' : '' ?>><?= e($category['label']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-4">
                    <label for="min_award" class="form-label">Minimum award ($)</label>
                    <input class="form-control" type="number" id="min_award" name="min_award" min="0" max="99999999.99" step="0.01" value="<?= e($value('min_award')) ?>">
                </div>
                <div class="col-md-4">
                    <label for="max_award" class="form-label">Maximum award ($)</label>
                    <input class="form-control" type="number" id="max_award" name="max_award" min="0" max="99999999.99" step="0.01" value="<?= e($value('max_award')) ?>">
                </div>
                <div class="col-md-4">
                    <label for="expired" class="form-label">Past deadlines</label>
                    <select class="form-select" id="expired" name="expired">
                        <option value="">Hide expired scholarships</option>
                        <option value="show" <?= $value('expired') === 'show' ? 'selected' : '' ?>>Show expired scholarships</option>
                    </select>
                </div>
                <div class="col-md-4">
                    <label for="deadline_after" class="form-label">Deadline on or after</label>
                    <input class="form-control" type="date" id="deadline_after" name="deadline_after" value="<?= e($value('deadline_after')) ?>">
                </div>
                <div class="col-md-4">
                    <label for="deadline_before" class="form-label">Deadline on or before</label>
                    <input class="form-control" type="date" id="deadline_before" name="deadline_before" value="<?= e($value('deadline_before')) ?>">
                </div>
                <?php foreach (['renewable' => 'Renewable', 'essay' => 'Essay required', 'financial_need' => 'Financial need required'] as $name => $label): ?>
                <div class="col-md-4">
                    <label class="form-label" for="<?= e($name) ?>"><?= e($label) ?></label>
                    <select class="form-select" id="<?= e($name) ?>" name="<?= e($name) ?>">
                        <option value="">Any</option>
                        <?php foreach (['Yes', 'No', 'Unknown'] as $choice): ?>
                        <option value="<?= e($choice) ?>" <?= $value($name) === $choice ? 'selected' : '' ?>><?= e($choice) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <?php endforeach; ?>
            </div>
        </details>
        <div class="row g-3 mt-1 align-items-end">
            <div class="col-md-4">
                <label for="sort" class="form-label">Sort by</label>
                <select class="form-select" id="sort" name="sort">
                    <?php foreach (['deadline' => 'Soonest deadline', 'award_high' => 'Highest award', 'name' => 'Scholarship name'] as $sort => $label): ?>
                    <option value="<?= e($sort) ?>" <?= $value('sort') === $sort ? 'selected' : '' ?>><?= e($label) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-md-8 d-flex gap-2 flex-wrap">
                <button class="btn btn-primary" type="submit">Search Scholarships</button>
                <button class="btn btn-outline-primary" type="reset">Clear filters</button>
            </div>
        </div>
    </form>
    <noscript><div class="alert alert-warning">Enable JavaScript to use live search, or <a href="scholarships.php">browse scholarships</a>.</div></noscript>
    <?php require __DIR__ . '/../includes/bookmark_picker.php'; ?>
    <section aria-labelledby="results-heading" id="search-results" aria-busy="false">
        <h2 class="h4" id="results-heading" tabindex="-1">Scholarship results</h2>
        <p id="search-status" role="status" aria-live="polite" aria-atomic="true">Preparing search…</p>
        <div id="search-error" class="alert alert-danger" role="alert" hidden>
            <span id="search-error-message"></span>
            <button type="button" id="search-retry" class="btn btn-sm btn-outline-danger ms-2">Try again</button>
        </div>
        <div id="results-content"></div>
        <nav id="search-pagination" class="mt-4" aria-label="Search result pages"></nav>
    </section>
</main>
<?php require __DIR__ . '/../includes/footer.php'; ?>
