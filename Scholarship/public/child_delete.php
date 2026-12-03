<?php
/**
 * Remove a child profile (FR-USER-02).
 * POST only. The profile must belong to the logged-in parent.
 * Interests and saved scholarships are removed by ON DELETE CASCADE.
 */
require_once __DIR__ . '/../includes/app.php';
require_role(['Parent']);

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    exit('Method not allowed.');
}

$token = is_string($_POST['csrf_token'] ?? null) ? $_POST['csrf_token'] : '';
if (!verify_csrf($token)) {
    flash('danger', 'Your form session expired. Please try again.');
    header('Location: parent_dashboard.php');
    exit;
}

$parentId = (int) current_user()['user_id'];
$profileId = filter_var($_POST['profile_id'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);

try {
    $stmt = $pdo->prepare('SELECT student_name FROM student_profiles WHERE profile_id = ? AND owner_user_id = ?');
    $stmt->execute([$profileId ?: 0, $parentId]);
    $name = $stmt->fetchColumn();

    if ($name === false) {
        http_response_code(404);
        exit('Child profile not found.');
    }

    $pdo->prepare('DELETE FROM student_profiles WHERE profile_id = ? AND owner_user_id = ?')
        ->execute([$profileId, $parentId]);

    flash('success', ($name !== null && $name !== '' ? $name : 'The child profile') . ' was removed.');
} catch (Throwable $error) {
    error_log('Child profile delete failed: ' . $error->getMessage());
    flash('danger', 'The child profile could not be removed. Please try again.');
}

header('Location: parent_dashboard.php');
exit;
