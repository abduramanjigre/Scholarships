<?php
require_once __DIR__ . '/../includes/app.php';
require_role(['Parent']);

$user = current_user();
$parent_id = (int) $user['user_id'];

$error = '';

// Get the child profile ID from the URL.
$profile_id = (int) ($_GET['id'] ?? 0);

if ($profile_id <= 0) {
    http_response_code(404);
    exit('Child profile not found.');
}

// Load this child only if the profile belongs to the logged-in parent.
$stmt = $pdo->prepare("
    SELECT profile_id, student_name, state_id, grade_level_id, gpa
    FROM student_profiles
    WHERE profile_id = ? AND owner_user_id = ?
");

$stmt->execute([$profile_id, $parent_id]);
$child = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$child) {
    http_response_code(404);
    exit('Child profile not found.');
}

// Load dropdown choices.
$states = $pdo->query("
    SELECT state_id, state_name
    FROM states
    ORDER BY state_name
")->fetchAll(PDO::FETCH_ASSOC);

$grades = $pdo->query("
    SELECT grade_level_id, grade_number
    FROM grade_levels
    ORDER BY grade_number
")->fetchAll(PDO::FETCH_ASSOC);

$fields = $pdo->query("
    SELECT field_id, field_name
    FROM fields_of_study
    ORDER BY field_name
")->fetchAll(PDO::FETCH_ASSOC);

// Load the child's current interests.
$stmt = $pdo->prepare("
    SELECT field_id
    FROM profile_interests
    WHERE profile_id = ?
");

$stmt->execute([$profile_id]);
$selected_fields = array_map('intval', $stmt->fetchAll(PDO::FETCH_COLUMN));

// Process the submitted form.
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $token = is_string($_POST['csrf_token'] ?? null)
        ? $_POST['csrf_token']
        : '';

    if (!verify_csrf($token)) {
        $error = 'Your form session expired. Please try again.';
    } else {

        $student_name = trim($_POST['student_name'] ?? '');
        $state_id = (int) ($_POST['state_id'] ?? 0);
        $grade_level_id = (int) ($_POST['grade_level_id'] ?? 0);
        $gpa_input = trim($_POST['gpa'] ?? '');
        $submitted_fields = $_POST['fields'] ?? [];

        if ($student_name === '' || strlen($student_name) > 150) {
            $error = 'Please enter a valid child name (maximum 150 characters).';

        } elseif ($state_id <= 0 || $grade_level_id <= 0) {
            $error = 'Please select a state and grade level.';

        } elseif (
            $gpa_input !== '' &&
            (!is_numeric($gpa_input) || $gpa_input < 0 || $gpa_input > 4)
        ) {
            $error = 'Please enter a GPA between 0 and 4.';

        } elseif (!is_array($submitted_fields)) {
            $error = 'Invalid fields of interest selection.';

        } else {

            $submitted_fields = array_unique(
                array_filter(array_map('intval', $submitted_fields))
            );

            try {
                $pdo->beginTransaction();

                // Update only the child owned by this parent.
                $update = $pdo->prepare("
                    UPDATE student_profiles
                    SET student_name = ?,
                        state_id = ?,
                        grade_level_id = ?,
                        gpa = ?
                    WHERE profile_id = ? AND owner_user_id = ?
                ");

                $update->execute([
                    $student_name,
                    $state_id,
                    $grade_level_id,
                    $gpa_input === '' ? null : $gpa_input,
                    $profile_id,
                    $parent_id
                ]);

                // Replace the child's saved interests.
                $delete = $pdo->prepare("
                    DELETE FROM profile_interests
                    WHERE profile_id = ?
                ");

                $delete->execute([$profile_id]);

                if (!empty($submitted_fields)) {
                    $insert = $pdo->prepare("
                        INSERT INTO profile_interests
                        (profile_id, field_id)
                        VALUES (?, ?)
                    ");

                    foreach ($submitted_fields as $field_id) {
                        if ($field_id > 0) {
                            $insert->execute([$profile_id, $field_id]);
                        }
                    }
                }

                $pdo->commit();

                header('Location: parent_dashboard.php');
                exit;

            } catch (PDOException $e) {

                if ($pdo->inTransaction()) {
                    $pdo->rollBack();
                }

                $error = 'Unable to update the child profile. Please try again.';
            }
        }

        // Keep submitted values in the form if validation fails.
        $child['student_name'] = $student_name;
        $child['state_id'] = $state_id;
        $child['grade_level_id'] = $grade_level_id;
        $child['gpa'] = $gpa_input;

        $selected_fields = $submitted_fields;
    }
}
$pageTitle = 'Edit Child Profile';
require __DIR__ . '/../includes/header.php';
require __DIR__ . '/../includes/nav.php';
?>

<main id="main-content" class="container py-5">

    <h1>Edit Child Profile</h1>

    <p>Update your child's information below.</p>

    <?php if ($error !== ''): ?>
        <p style="color: red;">
            <?= htmlspecialchars($error) ?>
        </p>
    <?php endif; ?>

    <form method="POST" action="child_edit.php?id=<?= $profile_id ?>">

        <?= csrf_field() ?>

        <label for="student_name">Child's Name:</label>
        <input
            type="text"
            id="student_name"
            name="student_name"
            maxlength="150"
            value="<?= htmlspecialchars($child['student_name'] ?? '') ?>"
            required
        >

        <br><br>

        <label for="state_id">State:</label>
        <select id="state_id" name="state_id" required>
            <option value="">Select a state</option>

            <?php foreach ($states as $state): ?>
                <option
                    value="<?= (int) $state['state_id'] ?>"
                    <?= (int) $child['state_id'] === (int) $state['state_id'] ? 'selected' : '' ?>
                >
                    <?= htmlspecialchars($state['state_name']) ?>
                </option>
            <?php endforeach; ?>

        </select>

        <br><br>

        <label for="grade_level_id">Grade Level:</label>
        <select id="grade_level_id" name="grade_level_id" required>
            <option value="">Select a grade</option>

            <?php foreach ($grades as $grade): ?>
                <option
                    value="<?= (int) $grade['grade_level_id'] ?>"
                    <?= (int) $child['grade_level_id'] === (int) $grade['grade_level_id'] ? 'selected' : '' ?>
                >
                    Grade <?= (int) $grade['grade_number'] ?>
                </option>
            <?php endforeach; ?>

        </select>

        <br><br>

        <label for="gpa">GPA:</label>
        <input
            type="number"
            id="gpa"
            name="gpa"
            min="0"
            max="4"
            step="0.01"
            value="<?= htmlspecialchars((string) ($child['gpa'] ?? '')) ?>"
        >

        <br><br>

        <label for="fields">Fields of Interest:</label>
        <p>You can select more than one field.</p>

        <select id="fields" name="fields[]" multiple size="6">
            <?php foreach ($fields as $field): ?>
                <option
                    value="<?= (int) $field['field_id'] ?>"
                    <?= in_array((int) $field['field_id'], $selected_fields, true) ? 'selected' : '' ?>
                >
                    <?= htmlspecialchars($field['field_name']) ?>
                </option>
            <?php endforeach; ?>
        </select>

        <br><br>

        <button type="submit">Save Changes</button>

    </form>

    <form method="post" action="child_delete.php" class="mt-4"
          data-confirm="Remove this child profile? Their saved scholarships and application statuses will also be deleted. This cannot be undone.">
        <?= csrf_field() ?>
        <input type="hidden" name="profile_id" value="<?= (int) $profile_id ?>">
        <button type="submit" class="btn btn-outline-danger">Remove Child</button>
    </form>

    <p>
        <a href="parent_dashboard.php">Back to Parent Dashboard</a>
    </p>

    </main>

<?php require __DIR__ . '/../includes/footer.php'; ?>