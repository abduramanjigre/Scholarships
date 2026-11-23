<?php
require_once __DIR__ . '/../includes/app.php';
require_once __DIR__ . '/../includes/profile_bookmarks.php';

$json = ($_SERVER['HTTP_ACCEPT'] ?? '') === 'application/json';
$fail = static function (int $code, string $message) use ($json): void {
    http_response_code($code);
    header('Content-Type: ' . ($json ? 'application/json' : 'text/plain; charset=utf-8'));
    exit($json ? json_encode(['message' => $message]) : $message);
};

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Allow: POST');
    $fail(405, 'Method not allowed.');
}
if (!in_array(current_user_role(), ['Student', 'Parent'], true)) {
    $fail(403, 'Sign in as a student or parent.');
}

$scholarshipId = positive_int($_POST['scholarship_id'] ?? null);
$profileId = positive_int($_POST['profile_id'] ?? null);
$token = $_POST['csrf_token'] ?? null;
$action = $_POST['action'] ?? 'save';
$status = $_POST['application_status'] ?? null;
if (!$scholarshipId || !$profileId || !is_string($token) || !verify_csrf($token)
    || !in_array($action, ['save', 'remove', 'status'], true)
    || ($action === 'status' && !in_array($status, APPLICATION_STATUSES, true))) {
    $fail(400, 'Invalid request.');
}

$pdo->beginTransaction();
try {
    $owner = $pdo->prepare('SELECT profile_id FROM student_profiles WHERE profile_id = ? AND owner_user_id = ? FOR UPDATE');
    $owner->execute([$profileId, current_user_id()]);
    if (!$owner->fetchColumn()) {
        $pdo->rollBack();
        $fail(403, 'You do not own this profile.');
    }

    if ($action === 'save') {
        $stmt = $pdo->prepare("INSERT INTO profile_saved_scholarships (profile_id, scholarship_id)
            SELECT ?, scholarship_id FROM scholarships WHERE scholarship_id = ? AND status = 'Active'
            ON DUPLICATE KEY UPDATE saved_at = profile_saved_scholarships.saved_at");
        $stmt->execute([$profileId, $scholarshipId]);
        if (!$stmt->rowCount()) {
            $active = $pdo->prepare("SELECT 1 FROM scholarships WHERE scholarship_id = ? AND status = 'Active'");
            $active->execute([$scholarshipId]);
            if (!$active->fetchColumn()) {
                $pdo->rollBack();
                $fail(404, 'Scholarship not available.');
            }
        }
    } elseif ($action === 'remove') {
        $stmt = $pdo->prepare('DELETE FROM profile_saved_scholarships WHERE profile_id = ? AND scholarship_id = ?');
        $stmt->execute([$profileId, $scholarshipId]);
    } else {
        $bookmark = $pdo->prepare('SELECT 1 FROM profile_saved_scholarships WHERE profile_id = ? AND scholarship_id = ? FOR UPDATE');
        $bookmark->execute([$profileId, $scholarshipId]);
        if (!$bookmark->fetchColumn()) {
            $pdo->rollBack();
            $fail(404, 'Bookmark not found.');
        }
        $stmt = $pdo->prepare('UPDATE profile_saved_scholarships SET application_status = ? WHERE profile_id = ? AND scholarship_id = ?');
        $stmt->execute([$status, $profileId, $scholarshipId]);
    }
    $pdo->commit();
} catch (Throwable $error) {
    if ($pdo->inTransaction()) $pdo->rollBack();
    $fail(500, user_error_message($error));
}

if ($json) {
    header('Content-Type: application/json');
    echo json_encode(['saved' => $action !== 'remove']);
    exit;
}
$days = positive_int($_POST['days'] ?? null);
$window = in_array($days, [30, 60, 90], true) ? '&days=' . $days : '';
header('Location: saved_scholarships.php?profile_id=' . $profileId . $window, true, 303);
