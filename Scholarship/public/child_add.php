
<?php
require_once __DIR__ . '/../includes/app.php';
require_role(['Parent']);

$user = current_user();
$parent_id = $user['user_id'];

$error = '';
$success = '';

// Load existing choices from the database.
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

// Process the form when the parent submits it.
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
        $selected_fields = $_POST['fields'] ?? [];

        if ($student_name === '' || strlen($student_name) > 150) {
            $error = 'Please enter a valid child name (maximum 150 characters).';

        } elseif ($state_id <= 0 || $grade_level_id <= 0) {
            $error = 'Please select a state and grade level.';

        } elseif (
            $gpa_input !== '' &&
            (!is_numeric($gpa_input) || $gpa_input < 0 || $gpa_input > 4)
        ) {
            $error = 'Please enter a GPA between 0 and 4.';

        } else {

            $selected_fields = array_unique(
                array_filter(array_map('intval', (array) $selected_fields))
            );

            try {
                $pdo->beginTransaction();

                // Create the child profile under the logged-in parent.
                $stmt = $pdo->prepare("
                    INSERT INTO student_profiles
                    (owner_user_id, student_name, state_id, grade_level_id, gpa)
                    VALUES (?, ?, ?, ?, ?)
                ");

                $stmt->execute([
                    $parent_id,
                    $student_name,
                    $state_id,
                    $grade_level_id,
                    $gpa_input === '' ? null : $gpa_input
                ]);

                $profile_id = (int) $pdo->lastInsertId();

                // Save the child's selected fields of interest.
                if (!empty($selected_fields)) {

                    $interest_stmt = $pdo->prepare("
                        INSERT INTO profile_interests
                        (profile_id, field_id)
                        VALUES (?, ?)
                    ");

                    foreach ($selected_fields as $field_id) {
                        if ($field_id > 0) {
                            $interest_stmt->execute([
                                $profile_id,
                                $field_id
                            ]);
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

                $error = 'Unable to save the child profile. Please check your selections and try again.';
            }
        }
    }
}


$pageTitle = 'Add Child Profile';
require __DIR__ . '/../includes/header.php';
require __DIR__ . '/../includes/nav.php';
?>

<main id="main-content" class="container py-5">

    <h1>Add Child Profile</h1>

    <p>Enter your child's information below.</p>

    <?php if ($error !== ''): ?>
        <p style="color: red;">
            <?= htmlspecialchars($error) ?>
        </p>
    <?php endif; ?>

    <form method="POST" action="">

        <?= csrf_field() ?>

        <label for="student_name">Child's Name:</label>
        <input
            type="text"
            id="student_name"
            name="student_name"
            maxlength="150"
            required
        >

        <br><br>

        <label for="state_id">State:</label>
        <select id="state_id" name="state_id" required>
            <option value="">Select a state</option>

            <?php foreach ($states as $state): ?>
                <option value="<?= (int) $state['state_id'] ?>">
                    <?= htmlspecialchars($state['state_name']) ?>
                </option>
            <?php endforeach; ?>

        </select>

        <br><br>

        <label for="grade_level_id">Grade Level:</label>
        <select id="grade_level_id" name="grade_level_id" required>
            <option value="">Select a grade</option>

            <?php foreach ($grades as $grade): ?>
                <option value="<?= (int) $grade['grade_level_id'] ?>">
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
        >

        <br><br>

        <label for="fields">Fields of Interest:</label>
        <p>You can select more than one field.</p>

        <select
            id="fields"
            name="fields[]"
            multiple
            size="6"
        >
            <?php foreach ($fields as $field): ?>
                <option value="<?= (int) $field['field_id'] ?>">
                    <?= htmlspecialchars($field['field_name']) ?>
                </option>
            <?php endforeach; ?>
        </select>

        <br><br>

        <button type="submit">Save Child Profile</button>

    </form>

    <p>
        <a href="parent_dashboard.php">Back to Parent Dashboard</a>
    </p>

    </main>

<?php require __DIR__ . '/../includes/footer.php'; ?>