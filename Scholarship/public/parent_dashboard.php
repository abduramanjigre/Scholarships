<?php
require_once __DIR__ . '/../includes/app.php';
require_role(['Parent']);

$user = current_user();
$parent_id = (int) $user['user_id'];

// Get only children belonging to the logged-in parent.
$stmt = $pdo->prepare("
    SELECT profile_id, student_name, state_id, grade_level_id, gpa
    FROM student_profiles
    WHERE owner_user_id = ?
    ORDER BY student_name ASC
");

$stmt->execute([$parent_id]);
$children = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Prepare an empty list for each child.
$saved_by_child = [];

foreach ($children as $child) {
    $saved_by_child[(int) $child['profile_id']] = [];
}

// Get saved scholarships belonging to these children's profiles.
$stmt = $pdo->prepare("
    SELECT
        sp.profile_id,
        s.scholarship_id,
        s.scholarship_name,
        s.award_min,
        s.award_max,
        s.application_deadline,
        s.rolling_deadline
    FROM student_profiles sp
    INNER JOIN profile_saved_scholarships pss
        ON pss.profile_id = sp.profile_id
    INNER JOIN scholarships s
        ON s.scholarship_id = pss.scholarship_id
    WHERE sp.owner_user_id = ?
      AND s.status = 'Active'
    ORDER BY s.application_deadline ASC, s.scholarship_name ASC
");

$stmt->execute([$parent_id]);
$saved_scholarships = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Organize scholarships by child.
foreach ($saved_scholarships as $scholarship) {
    $profile_id = (int) $scholarship['profile_id'];

    if (isset($saved_by_child[$profile_id])) {
        $saved_by_child[$profile_id][] = $scholarship;
    }
}

$pageTitle = 'Parent Dashboard';
require __DIR__ . '/../includes/header.php';
require __DIR__ . '/../includes/nav.php';
?>

<main id="main-content" class="container py-5">
<?php require __DIR__ . '/../includes/flash.php'; ?>

    <h1>Parent Dashboard</h1>

    <p>Welcome to your Parent Dashboard!</p>

    <h2>My Children</h2>

    <p>
        <a href="child_add.php">+ Add a Child</a>
    </p>

    <?php if (count($children) > 0): ?>

        <?php foreach ($children as $child): ?>

            <?php
            $profile_id = (int) $child['profile_id'];
            $child_scholarships = $saved_by_child[$profile_id] ?? [];
            ?>

            <section>
                <h3>
                    <?= htmlspecialchars($child['student_name'] ?? 'Unnamed Child') ?>
                </h3>

                <p>
                    <strong>GPA:</strong>
                    <?= htmlspecialchars((string) ($child['gpa'] ?? 'Not provided')) ?>
                </p>

                <p>
                    <a href="child_edit.php?id=<?= $profile_id ?>">
                        Edit Child
                    </a>
                </p>

                <h4>Saved Scholarships</h4>
                <p><a href="saved_scholarships.php?profile_id=<?= $profile_id ?>">Track applications and deadlines</a></p>

                <?php if (!empty($child_scholarships)): ?>

                    <ul>
                        <?php foreach ($child_scholarships as $scholarship): ?>

                            <li>
                                <strong>
                                    <?= htmlspecialchars($scholarship['scholarship_name']) ?>
                                </strong>

                                <br>

                                <?php if ($scholarship['award_min'] !== null || $scholarship['award_max'] !== null): ?>
                                    Award:
                                    <?= htmlspecialchars((string) ($scholarship['award_min'] ?? 'Not specified')) ?>
                                    -
                                    <?= htmlspecialchars((string) ($scholarship['award_max'] ?? 'Not specified')) ?>
                                    <br>
                                <?php endif; ?>

                                <?php if (!empty($scholarship['rolling_deadline'])): ?>
                                    Deadline: Rolling deadline

                                <?php elseif (!empty($scholarship['application_deadline'])): ?>
                                    Deadline:
                                    <?= htmlspecialchars($scholarship['application_deadline']) ?>

                                <?php else: ?>
                                    Deadline: Not provided
                                <?php endif; ?>
                            </li>

                        <?php endforeach; ?>
                    </ul>

                <?php else: ?>

                    <p>No scholarships have been saved for this child yet.</p>

                <?php endif; ?>

                <h4>Upcoming Deadlines</h4>

                <?php
                $upcoming_found = false;
                ?>

                <ul>
                    <?php foreach ($child_scholarships as $scholarship): ?>

                        <?php
                        $deadline = $scholarship['application_deadline'];

                        if (
                            !empty($deadline) &&
                            $deadline >= date('Y-m-d') &&
                            empty($scholarship['rolling_deadline'])
                        ):
                            $upcoming_found = true;
                        ?>

                            <li>
                                <?= htmlspecialchars($scholarship['scholarship_name']) ?>
                                —
                                <?= htmlspecialchars($deadline) ?>
                            </li>

                        <?php endif; ?>

                    <?php endforeach; ?>
                </ul>

                <?php if (!$upcoming_found): ?>
                    <p>No upcoming fixed deadlines for this child.</p>
                <?php endif; ?>

            </section>

            <hr>

        <?php endforeach; ?>

    <?php else: ?>

        <p>You have not added any children yet.</p>

    <?php endif; ?>
    </main>

<?php require __DIR__ . '/../includes/footer.php'; ?>