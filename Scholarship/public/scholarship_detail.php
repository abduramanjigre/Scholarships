<?php
require_once __DIR__ . '/../includes/app.php';

// Get and validate the scholarship ID.
$scholarshipId = positive_int($_GET['id'] ?? null);

$scholarship = null;

if ($scholarshipId !== null) {
    // Retrieve only active scholarships.
    $stmt = $pdo->prepare("
        SELECT s.*, p.provider_name, st.state_name, nt.theme_name
        FROM scholarships s
        JOIN providers p ON p.provider_id = s.provider_id
        JOIN states st ON st.state_id = s.state_id
        LEFT JOIN national_themes nt
            ON nt.national_theme_id = s.national_theme_id
        WHERE s.scholarship_id = :id
          AND s.status = 'Active'
        LIMIT 1
    ");

    $stmt->execute([':id' => $scholarshipId]);
    $scholarship = $stmt->fetch();
}

// Show a not-found page for invalid, missing, or archived records.
if (!$scholarship) {
    http_response_code(404);
}

// Retrieve eligible grades.
$grades = [];
$categories = [];
$fields = [];

if ($scholarship) {
    $stmt = $pdo->prepare("
        SELECT gl.grade_number
        FROM scholarship_grades sg
        JOIN grade_levels gl
            ON gl.grade_level_id = sg.grade_level_id
        WHERE sg.scholarship_id = ?
        ORDER BY gl.grade_number
    ");
    $stmt->execute([$scholarshipId]);
    $grades = $stmt->fetchAll();

    // Retrieve scholarship categories.
    $stmt = $pdo->prepare("
        SELECT c.category_name
        FROM scholarship_categories sc
        JOIN categories c ON c.category_id = sc.category_id
        WHERE sc.scholarship_id = ?
        ORDER BY c.category_name
    ");
    $stmt->execute([$scholarshipId]);
    $categories = $stmt->fetchAll();

    // Retrieve fields of study.
    $stmt = $pdo->prepare("
        SELECT f.field_name
        FROM scholarship_fields sf
        JOIN fields_of_study f ON f.field_id = sf.field_id
        WHERE sf.scholarship_id = ?
        ORDER BY f.field_name
    ");
    $stmt->execute([$scholarshipId]);
    $fields = $stmt->fetchAll();
}

$pageTitle = $scholarship
    ? $scholarship['scholarship_name']
    : 'Scholarship Not Found';

require __DIR__ . '/../includes/header.php';
require __DIR__ . '/../includes/nav.php';
require __DIR__ . '/../includes/dev_banner.php';
?>

<main id="main-content" class="container py-5">

<main id="main-content" class="container py-5">

<?php if (!$scholarship): ?>

    <div class="alert alert-warning">
        <h1 class="h4">Scholarship Not Found</h1>
        <p>This scholarship does not exist, or it is no longer available.</p>
        <a href="scholarships.php" class="btn btn-primary">
            Return to Scholarships
        </a>
    </div>

<?php else: ?>

    <?php
    $urlParts = parse_url($scholarship['official_url']);
    $scheme = is_array($urlParts) ? strtolower($urlParts['scheme'] ?? '') : '';

    $safeUrl = in_array($scheme, ['http', 'https'], true)
        ? $scholarship['official_url']
        : null;

    // Load children belonging only to the logged-in parent.
    $parentChildren = [];
    $isParent = current_user_role() === 'Parent';

    if ($isParent) {
        $parentId = current_user_id();

        $stmt = $pdo->prepare("
            SELECT profile_id, student_name
            FROM student_profiles
            WHERE owner_user_id = ?
            ORDER BY student_name ASC
        ");

        $stmt->execute([$parentId]);
        $parentChildren = $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
    ?>

    <div class="mb-4">
        <a href="scholarships.php">&larr; Back to Scholarships</a>
    </div>

    <?php if (($_GET['saved'] ?? '') === '1'): ?>
        <div class="alert alert-success">
            Scholarship saved to the child's profile successfully!
        </div>
    <?php endif; ?>

    <article class="card shadow-sm">
        <div class="card-body p-4">

            <h1 class="fw-bold mb-2">
                <?= e($scholarship['scholarship_name']) ?>
            </h1>

            <p class="text-muted mb-4">
                Provided by <?= e($scholarship['provider_name']) ?>
            </p>

            <h2 class="h4">Scholarship Information</h2>

            <p>
                <strong>State:</strong>
                <?= e($scholarship['state_name']) ?>
            </p>

            <p>
                <strong>Scholarship Type:</strong>
                <?= e($scholarship['national_vs_local']) ?>
            </p>

            <p>
                <strong>School Level:</strong>
                <?= e($scholarship['middle_high_both']) ?>
            </p>

            <p>
                <strong>Eligible Grades:</strong>
                <?php if ($grades): ?>
                    <?= e(implode(', ', array_map(
                        fn($g) => 'Grade ' . $g['grade_number'],
                        $grades
                    ))) ?>
                <?php else: ?>
                    Not listed
                <?php endif; ?>
            </p>

            <p>
                <strong>Award Amount:</strong>
                <?= e(money_value(
                    $scholarship['award_min'],
                    $scholarship['award_max']
                )) ?>
            </p>

            <p>
                <strong>Number of Awards:</strong>
                <?= e($scholarship['number_of_awards'] ?? 'Not listed') ?>
            </p>

            <p>
                <strong>Application Opens:</strong>
                <?= e($scholarship['application_open_date'] ?: 'Not listed') ?>
            </p>

            <p>
                <strong>Application Deadline:</strong>
                <?= e(deadline_value(
                    $scholarship['application_deadline'],
                    $scholarship['rolling_deadline']
                )) ?>
            </p>

            <p>
                <strong>Renewable:</strong>
                <?= e($scholarship['renewable']) ?>
            </p>

            <hr>

            <h2 class="h4">Eligibility Requirements</h2>

            <p>
                <strong>Minimum GPA:</strong>
                <?= e($scholarship['minimum_gpa'] ?? 'Not listed') ?>
            </p>

            <p>
                <strong>Residency Requirement:</strong>
                <?= nl2br(e($scholarship['residency_requirement'] ?: 'Not listed')) ?>
            </p>

            <?php
            $requirements = [
                'Financial Need Required' => 'financial_need_required',
                'Essay Required' => 'essay_required',
                'Recommendation Required' => 'recommendation_required',
                'Transcript or Test Required' => 'transcript_test_required',
                'Community Service Required' => 'community_service_requirement',
                'Leadership Required' => 'leadership_requirement',
            ];
            ?>

            <?php foreach ($requirements as $label => $column): ?>
                <p>
                    <strong><?= e($label) ?>:</strong>
                    <?= e($scholarship[$column]) ?>
                </p>
            <?php endforeach; ?>

            <p>
                <strong>Other Requirements:</strong>
                <?= nl2br(e(
                    $scholarship['other_eligibility_requirements']
                    ?: 'Not listed'
                )) ?>
            </p>

            <p>
                <strong>Application Method:</strong>
                <?= e($scholarship['application_method'] ?: 'Not listed') ?>
            </p>

            <hr>

            <h2 class="h4">Additional Information</h2>

            <p>
                <strong>Maximum Potential Value:</strong>
                <?= $scholarship['maximum_potential_value'] !== null
                    ? '$' . number_format((float) $scholarship['maximum_potential_value'], 2)
                    : 'Not listed' ?>
            </p>

            <p>
                <strong>Categories:</strong>
                <?= $categories
                    ? e(implode(', ', array_column($categories, 'category_name')))
                    : 'Not listed' ?>
            </p>

            <p>
                <strong>Fields of Study:</strong>
                <?= $fields
                    ? e(implode(', ', array_column($fields, 'field_name')))
                    : 'Not listed' ?>
            </p>

            <?php if ($scholarship['theme_name']): ?>
                <p>
                    <strong>National Theme:</strong>
                    <?= e($scholarship['theme_name']) ?>
                </p>
            <?php endif; ?>

            <p>
                <strong>Verification Date:</strong>
                <?= e($scholarship['verification_date']) ?>

                <?php if (is_stale($scholarship['verification_date'])): ?>
                    <span class="badge bg-warning text-dark">
                        Needs Reverification
                    </span>
                <?php endif; ?>
            </p>

            <?php if ($safeUrl): ?>
                <a
                    href="<?= e($safeUrl) ?>"
                    target="_blank"
                    rel="noopener noreferrer"
                    class="btn btn-primary mt-3"
                >
                    Visit Official Scholarship Website
                </a>
            <?php else: ?>
                <p class="text-muted">
                    The official website link is unavailable.
                </p>
            <?php endif; ?>

            <?php if ($isParent): ?>

                <hr class="my-4">

                <h2 class="h4">Save Scholarship for a Child</h2>

                <?php if (!empty($parentChildren)): ?>

                    <form action="save_child_scholarship.php" method="POST">

                        <?= csrf_field() ?>

                        <input
                            type="hidden"
                            name="scholarship_id"
                            value="<?= (int) $scholarship['scholarship_id'] ?>"
                        >

                        <div class="mb-3">
                            <label for="profile_id" class="form-label">
                                Select a Child
                            </label>

                            <select
                                name="profile_id"
                                id="profile_id"
                                class="form-select"
                                required
                            >
                                <option value="">Choose a child</option>

                                <?php foreach ($parentChildren as $child): ?>
                                    <option value="<?= (int) $child['profile_id'] ?>">
                                        <?= e($child['student_name'] ?: 'Unnamed Child') ?>
                                    </option>
                                <?php endforeach; ?>

                            </select>
                        </div>

                        <button type="submit" class="btn btn-success">
                            Save Scholarship
                        </button>

                    </form>

                <?php else: ?>

                    <p>You have not added any children yet.</p>

                    <a href="child_add.php" class="btn btn-outline-primary">
                        Add a Child
                    </a>

                <?php endif; ?>

            <?php endif; ?>

        </div>
    </article>

<?php endif; ?>

</main>

<?php require __DIR__ . '/../includes/footer.php'; ?>
