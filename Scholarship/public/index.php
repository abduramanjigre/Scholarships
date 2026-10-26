<?php
require_once __DIR__ . '/../includes/app.php';

$states = $pdo->query("SELECT state_id, state_name FROM states WHERE state_code <> 'National' ORDER BY state_name")->fetchAll();
$grades = $pdo->query('SELECT grade_level_id, grade_number FROM grade_levels ORDER BY grade_number')->fetchAll();
$fields = $pdo->query('SELECT field_id, field_name FROM fields_of_study ORDER BY field_name')->fetchAll();

$pageTitle = 'Home';
require __DIR__ . '/../includes/header.php';
require __DIR__ . '/../includes/nav.php';
require __DIR__ . '/../includes/dev_banner.php';
?>
<header class="hero">
    <div class="container text-center">
        <h1 class="display-5 fw-bold">Find Scholarships That Fit You</h1>
        <p class="lead mt-3 mb-0">Discover scholarship opportunities based on your state, grade level, and field of study.</p>
    </div>
</header>
<main id="main-content">
    <section class="container py-5">
        <div class="search-panel mx-auto" style="max-width: 1050px;">
            <h2 class="section-title text-center mb-4">Find Scholarships</h2>
            <form action="scholarships.php" method="get">
                <div class="row g-3">
                    <div class="col-md-4">
                        <label for="state" class="form-label">State</label>
                        <select id="state" name="state" class="form-select" required>
                            <option value="">Select state</option>
                            <?php foreach ($states as $state): ?>
                                <option value="<?= (int)$state['state_id'] ?>"><?= e($state['state_name']) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-md-4">
                        <label for="grade" class="form-label">Grade Level</label>
                        <select id="grade" name="grade" class="form-select" required>
                            <option value="">Select grade</option>
                            <?php foreach ($grades as $grade): ?>
                                <option value="<?= (int)$grade['grade_level_id'] ?>">Grade <?= (int)$grade['grade_number'] ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-md-4">
                        <label for="field" class="form-label">Field of Study</label>
                        <select id="field" name="field" class="form-select" required>
                            <option value="">Select field</option>
                            <?php foreach ($fields as $field): ?>
                                <option value="<?= (int)$field['field_id'] ?>"><?= e($field['field_name']) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                </div>
                <div class="text-center mt-4"><button class="btn btn-primary px-5" type="submit">Search Scholarships</button></div>
            </form>
        </div>
    </section>
    <section class="py-5 bg-white border-top border-bottom">
        <div class="container">
            <h2 class="section-title text-center mb-5">How It Works</h2>
            <div class="row text-center g-4">
                <div class="col-md-4"><div class="step-number">1</div><h3 class="h5">Enter Your Criteria</h3><p class="text-muted mb-0">Choose your state, grade level, and field of study.</p></div>
                <div class="col-md-4"><div class="step-number">2</div><h3 class="h5">Find Opportunities</h3><p class="text-muted mb-0">Review scholarships that match your information and interests.</p></div>
                <div class="col-md-4"><div class="step-number">3</div><h3 class="h5">Apply</h3><p class="text-muted mb-0">Visit the official scholarship provider to verify details and apply.</p></div>
            </div>
        </div>
    </section>
</main>
<?php require __DIR__ . '/../includes/footer.php'; ?>
