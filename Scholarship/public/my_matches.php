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
$profiles = get_owned_student_profiles($pdo, $userId);

$profile = null;
$matches = [];
$message = '';

if (isset($_GET['id'])) {
    $profileId = filter_var(
        $_GET['id'],
        FILTER_VALIDATE_INT,
        ['options' => ['min_range' => 1]]
    );

    if ($profileId === false) {
        http_response_code(404);
        exit('Profile not found.');
    }

    // Find the requested profile only if this user owns it.
    $profileStatement = $pdo->prepare(
        'SELECT profile_id, student_name, state_id, grade_level_id
         FROM student_profiles
         WHERE profile_id = ? AND owner_user_id = ?'
    );

    $profileStatement->execute([$profileId, $userId]);
    $profile = $profileStatement->fetch(PDO::FETCH_ASSOC);

    if (!$profile) {
        http_response_code(404);
        exit('Profile not found.');
    }

    $interests = get_owned_profile_interests($pdo, $userId, $profileId);

    if (empty($profile['state_id']) || empty($profile['grade_level_id'])) {
        $message = 'Add a state and grade level to this profile first.';
    } elseif (!$interests) {
        $message = 'Add at least one field of interest to this profile first.';
    } else {
        $sql = "
            SELECT
                s.scholarship_id,
                s.scholarship_name,
                s.award_min,
                s.award_max,
                s.application_deadline,
                s.rolling_deadline,
                p.provider_name
            FROM student_profiles AS sp
            JOIN scholarships AS s
              ON (
                  s.state_id = sp.state_id
                  OR EXISTS (
                      SELECT 1
                      FROM states AS st
                      WHERE st.state_id = s.state_id
                        AND st.state_code = 'National'
                  )
              )
            JOIN providers AS p ON p.provider_id = s.provider_id
            WHERE sp.profile_id = ?
              AND sp.owner_user_id = ?
              AND s.status = 'Active'
              AND (
                  s.rolling_deadline = 1
                  OR s.application_deadline IS NULL
                  OR s.application_deadline >= CURRENT_DATE
              )
              AND EXISTS (
                  SELECT 1
                  FROM scholarship_grades AS sg
                  WHERE sg.scholarship_id = s.scholarship_id
                    AND sg.grade_level_id = sp.grade_level_id
              )
              AND EXISTS (
                  SELECT 1
                  FROM scholarship_fields AS sf
                  JOIN fields_of_study AS fs ON fs.field_id = sf.field_id
                  WHERE sf.scholarship_id = s.scholarship_id
                    AND (
                        fs.field_name = 'General/Undecided'
                        OR EXISTS (
                            SELECT 1
                            FROM profile_interests AS pi
                            WHERE pi.profile_id = sp.profile_id
                              AND pi.field_id = sf.field_id
                        )
                    )
              )
            ORDER BY
                s.application_deadline IS NULL,
                s.application_deadline ASC,
                s.scholarship_name ASC,
                s.scholarship_id ASC
        ";

        $matchStatement = $pdo->prepare($sql);
        $matchStatement->execute([$profileId, $userId]);
        $matches = $matchStatement->fetchAll(PDO::FETCH_ASSOC);
    }
}

$pageTitle = 'My Matches';

require __DIR__ . '/../includes/header.php';
require __DIR__ . '/../includes/nav.php';
?>

<main class="container py-5">
    <h1>My Matches</h1>

    <?php if (!$profiles): ?>
        <p>You don’t have a student profile yet.</p>
        <a href="student_profile.php">Create a profile</a>

    <?php elseif (!$profile): ?>
        <p>Choose one of your profiles:</p>
        <ul>
            <?php foreach ($profiles as $item): ?>
                <li>
                    <a href="my_matches.php?id=<?= (int) $item['profile_id'] ?>">
                        <?= e($item['student_name']) ?>
                    </a>
                </li>
            <?php endforeach; ?>
        </ul>

    <?php else: ?>
        <p>Matches for <strong><?= e($profile['student_name']) ?></strong></p>

        <?php if ($message !== ''): ?>
            <div class="alert alert-info"><?= e($message) ?></div>
            <a href="student_profile_edit.php?id=<?= (int) $profile['profile_id'] ?>">
                Edit profile
            </a>

        <?php elseif (!$matches): ?>
            <p>No scholarships match this profile right now.</p>

        <?php else: ?>
            <p><?= count($matches) ?> scholarship(s) found.</p>
            <div class="table-responsive">
                <table class="table">
                    <thead>
                        <tr>
                            <th>Scholarship</th>
                            <th>Provider</th>
                            <th>Award</th>
                            <th>Deadline</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($matches as $match): ?>
                            <tr>
                            <td>
    <a href="scholarship_detail.php?id=<?= (int) $match['scholarship_id'] ?>&amp;profile_id=<?= (int) $profile['profile_id'] ?>">
        <?= e($match['scholarship_name']) ?>
    </a>
</td>
                                <td><?= e($match['provider_name']) ?></td>
                                <td>
                                    <?= e(money_value(
                                        $match['award_min'],
                                        $match['award_max']
                                    )) ?>
                                </td>
                                <td>
                                    <?= e(deadline_value(
                                        $match['application_deadline'],
                                        $match['rolling_deadline']
                                    )) ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>

        <a href="my_matches.php">Choose another profile</a>
    <?php endif; ?>
</main>

<?php require __DIR__ . '/../includes/footer.php'; ?>
