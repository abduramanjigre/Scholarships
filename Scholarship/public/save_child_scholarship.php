
<?php
require_once __DIR__ . '/../includes/app.php';

require_role(['Parent']);

$parent_id = current_user_id();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    exit('Method not allowed.');
}

$scholarship_id = positive_int($_POST['scholarship_id'] ?? null);
$profile_id = positive_int($_POST['profile_id'] ?? null);

if (
    $scholarship_id === null ||
    $profile_id === null ||
    !verify_csrf($_POST['csrf_token'] ?? '')
) {
    http_response_code(400);
    exit('Invalid request. Please go back and try again.');
}

$stmt = $pdo->prepare("
    SELECT scholarship_id
    FROM scholarships
    WHERE scholarship_id = ?
      AND status = 'Active'
    LIMIT 1
");
$stmt->execute([$scholarship_id]);

if (!$stmt->fetchColumn()) {
    http_response_code(404);
    exit('Scholarship not found or no longer available.');
}

$stmt = $pdo->prepare("
    SELECT profile_id
    FROM student_profiles
    WHERE profile_id = ?
      AND owner_user_id = ?
    LIMIT 1
");
$stmt->execute([$profile_id, $parent_id]);

if (!$stmt->fetchColumn()) {
    http_response_code(403);
    exit('You cannot save scholarships to this child profile.');
}

$stmt = $pdo->prepare("
    INSERT IGNORE INTO profile_saved_scholarships
        (profile_id, scholarship_id)
    VALUES (?, ?)
");
$stmt->execute([$profile_id, $scholarship_id]);

header('Location: scholarship_detail.php?id=' . $scholarship_id . '&saved=1');
exit;
