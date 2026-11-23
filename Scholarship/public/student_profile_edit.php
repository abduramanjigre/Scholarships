<?php

declare(strict_types=1);

require_once __DIR__ . '/../includes/app.php';
require_once __DIR__ . '/../includes/student_profiles.php';

require_role(['Student']);
$user = current_user();

if (!$user) {
    header('Location: login.php');
    exit;
}

$userId = (int) $user['user_id'];

$profileId = filter_var(
    $_GET['id'] ?? null,
    FILTER_VALIDATE_INT,
    ['options' => ['min_range' => 1]]
);

if ($profileId === false) {
    http_response_code(404);
    exit('Profile not found.');
}

// A profile is available only to its owner.
$statement = $pdo->prepare(
    'SELECT profile_id, student_name, state_id, grade_level_id
     FROM student_profiles
     WHERE profile_id = ? AND owner_user_id = ?'
);

$statement->execute([$profileId, $userId]);
$profile = $statement->fetch(PDO::FETCH_ASSOC);

if (!$profile) {
    http_response_code(404);
    exit('Profile not found.');
}

$states = $pdo->query(
    "SELECT state_id, state_name
     FROM states
     WHERE state_code <> 'National'
     ORDER BY state_name"
)->fetchAll(PDO::FETCH_ASSOC);

$grades = $pdo->query(
    'SELECT grade_level_id, grade_number
     FROM grade_levels
     ORDER BY grade_number'
)->fetchAll(PDO::FETCH_ASSOC);

$fields = $pdo->query(
    'SELECT field_id, field_name
     FROM fields_of_study
     ORDER BY field_name'
)->fetchAll(PDO::FETCH_ASSOC);

$selectedFields = get_owned_profile_interests($pdo, $userId, $profileId);

$name = $profile['student_name'] ?? '';
$stateId = (int) ($profile['state_id'] ?? 0);
$gradeId = (int) ($profile['grade_level_id'] ?? 0);
$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = is_string($_POST['student_name'] ?? null)
        ? trim($_POST['student_name'])
        : '';

    $stateId = filter_var(
        $_POST['state_id'] ?? null,
        FILTER_VALIDATE_INT,
        ['options' => ['min_range' => 1]]
    ) ?: 0;

    $gradeId = filter_var(
        $_POST['grade_level_id'] ?? null,
        FILTER_VALIDATE_INT,
        ['options' => ['min_range' => 1]]
    ) ?: 0;

    $token = is_string($_POST['csrf_token'] ?? null)
        ? $_POST['csrf_token']
        : null;

    if (!verify_csrf($token)) {
        $errors[] = 'Your form expired. Refresh the page and try again.';
    }

    if ($name === '' || strlen($name) > 150) {
        $errors[] = 'Enter a student name of 150 characters or fewer.';
    }

    $validStateIds = array_map('intval', array_column($states, 'state_id'));
    $validGradeIds = array_map('intval', array_column($grades, 'grade_level_id'));
    $validFieldIds = array_map('intval', array_column($fields, 'field_id'));

    if (!in_array($stateId, $validStateIds, true)) {
        $errors[] = 'Choose a valid state.';
    }

    if (!in_array($gradeId, $validGradeIds, true)) {
        $errors[] = 'Choose a valid grade level.';
    }

    $selectedFields = [];
    $submittedFields = $_POST['fields'] ?? [];

    if (!is_array($submittedFields)) {
        $errors[] = 'Choose valid fields of interest.';
    } else {
        foreach ($submittedFields as $value) {
            $fieldId = filter_var(
                $value,
                FILTER_VALIDATE_INT,
                ['options' => ['min_range' => 1]]
            );

            if ($fieldId === false || !in_array($fieldId, $validFieldIds, true)) {
                $errors[] = 'Choose valid fields of interest.';
                break;
            }

            $selectedFields[] = $fieldId;
        }

        $selectedFields = array_values(array_unique($selectedFields));
    }

    if (!$errors) {
        try {
            $pdo->beginTransaction();

            // Check and lock the owned profile before making changes.
            $lock = $pdo->prepare(
                'SELECT profile_id FROM student_profiles
                 WHERE profile_id = ? AND owner_user_id = ?
                 FOR UPDATE'
            );
            $lock->execute([$profileId, $userId]);

            if (!$lock->fetchColumn()) {
                $pdo->rollBack();
                http_response_code(404);
                exit('Profile not found.');
            }

            $update = $pdo->prepare(
                'UPDATE student_profiles
                 SET student_name = ?, state_id = ?, grade_level_id = ?
                 WHERE profile_id = ? AND owner_user_id = ?'
            );

            $update->execute([
                $name,
                $stateId,
                $gradeId,
                $profileId,
                $userId,
            ]);

            $delete = $pdo->prepare(
                'DELETE FROM profile_interests WHERE profile_id = ?'
            );
            $delete->execute([$profileId]);

            $insert = $pdo->prepare(
                'INSERT INTO profile_interests (profile_id, field_id)
                 VALUES (?, ?)'
            );

            foreach ($selectedFields as $fieldId) {
                $insert->execute([$profileId, $fieldId]);
            }

            $pdo->commit();

            $_SESSION['student_profile_updated'] = true;
            header('Location: student_profile.php');
            exit;
        } catch (Throwable $error) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }

            error_log('Student profile update error: ' . $error->getMessage());
            $errors[] = 'The profile could not be updated. Please try again.';
        }
    }
}

$pageTitle = 'Edit student profile';

require __DIR__ . '/../includes/header.php';
require __DIR__ . '/../includes/nav.php';
?>

<main class="container py-5">
    <h1>Edit student profile</h1>

    <?php if ($errors): ?>
        <div class="alert alert-danger" role="alert">
            <ul class="mb-0">
                <?php foreach ($errors as $error): ?>
                    <li><?= e($error) ?></li>
                <?php endforeach; ?>
            </ul>
        </div>
    <?php endif; ?>

    <form method="post" class="col-lg-7">
        <?= csrf_field() ?>

        <div class="mb-3">
            <label class="form-label" for="student_name">Student name</label>
            <input class="form-control" id="student_name" name="student_name"
                   value="<?= e($name) ?>" maxlength="150" required>
        </div>

        <div class="mb-3">
            <label class="form-label" for="state_id">State</label>
            <select class="form-select" id="state_id" name="state_id" required>
                <option value="">Choose a state</option>
                <?php foreach ($states as $state): ?>
                    <option value="<?= (int) $state['state_id'] ?>"
                        <?= $stateId === (int) $state['state_id'] ? 'selected' : '' ?>>
                        <?= e($state['state_name']) ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>

        <div class="mb-3">
            <label class="form-label" for="grade_level_id">Grade level</label>
            <select class="form-select" id="grade_level_id"
                    name="grade_level_id" required>
                <option value="">Choose a grade</option>
                <?php foreach ($grades as $grade): ?>
                    <option value="<?= (int) $grade['grade_level_id'] ?>"
                        <?= $gradeId === (int) $grade['grade_level_id'] ? 'selected' : '' ?>>
                        Grade <?= (int) $grade['grade_number'] ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>

        <fieldset class="mb-3">
            <legend class="h5">Fields of interest</legend>
            <p class="text-muted">Choose any that apply.</p>

            <?php foreach ($fields as $field): ?>
                <?php $fieldId = (int) $field['field_id']; ?>
                <div class="form-check">
                    <input class="form-check-input" type="checkbox"
                           id="field_<?= $fieldId ?>" name="fields[]"
                           value="<?= $fieldId ?>"
                           <?= in_array($fieldId, $selectedFields, true) ? 'checked' : '' ?>>
                    <label class="form-check-label" for="field_<?= $fieldId ?>">
                        <?= e($field['field_name']) ?>
                    </label>
                </div>
            <?php endforeach; ?>
        </fieldset>

        <button class="btn btn-primary" type="submit">Save changes</button>
        <a class="ms-3" href="student_profile.php">Back to profiles</a>
    </form>
</main>

<?php require __DIR__ . '/../includes/footer.php'; ?>