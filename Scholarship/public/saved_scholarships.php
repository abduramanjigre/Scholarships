<?php
require_once __DIR__ . '/../includes/app.php';
require_once __DIR__ . '/../includes/profile_bookmarks.php';
require_role(['Student', 'Parent']);

$profiles = array_column(bookmark_profiles($pdo), null, 'profile_id');
$profileId = isset($_GET['profile_id']) ? positive_int($_GET['profile_id']) : array_key_first($profiles);
if (isset($_GET['profile_id']) && !isset($profiles[$profileId])) {
    http_response_code(403);
    exit('You do not own this profile.');
}

$days = positive_int($_GET['days'] ?? null);
$days = in_array($days, [30, 60, 90], true) ? $days : null;
$bookmarks = [];
if ($profileId !== null) {
    $sql = "SELECT s.scholarship_id, s.scholarship_name, s.application_deadline,
                   s.rolling_deadline, s.status, ps.application_status,
                   DATEDIFF(s.application_deadline, CURDATE()) AS days_left
            FROM profile_saved_scholarships ps
            JOIN scholarships s ON s.scholarship_id = ps.scholarship_id
            JOIN student_profiles sp ON sp.profile_id = ps.profile_id
            WHERE ps.profile_id = ? AND sp.owner_user_id = ?";
    if ($days !== null) {
        $sql .= " AND s.status = 'Active' AND s.rolling_deadline = 0
                  AND DATEDIFF(s.application_deadline, CURDATE()) BETWEEN 0 AND " . $days;
    }
    $sql .= ' ORDER BY s.application_deadline IS NULL, s.application_deadline, s.scholarship_name';
    $stmt = $pdo->prepare($sql);
    $stmt->execute([$profileId, current_user_id()]);
    $bookmarks = $stmt->fetchAll();
}

$pageTitle = 'Saved Scholarships';
require __DIR__ . '/../includes/header.php';
require __DIR__ . '/../includes/nav.php';
?>
<main id="main-content" class="container py-5">
    <h1><?= e($pageTitle) ?></h1>
    <?php if (!$profiles): ?>
        <p><a href="<?= current_user_role() === 'Parent' ? 'child_add.php' : 'student_profile.php' ?>">Create a profile to get started</a>.</p>
    <?php else: ?>
        <form method="get" class="row g-3 align-items-end my-3">
            <div class="col-sm-4">
                <label class="form-label" for="profile_id">Profile</label>
                <select class="form-select" name="profile_id" id="profile_id">
                    <?php foreach ($profiles as $profile): ?>
                        <option value="<?= (int)$profile['profile_id'] ?>" <?= (int)$profile['profile_id'] === (int)$profileId ? 'selected' : '' ?>>
                            <?= e($profile['student_name']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-sm-4">
                <label class="form-label" for="days">Upcoming deadlines</label>
                <select class="form-select" name="days" id="days">
                    <option value="">All saved scholarships</option>
                    <?php foreach ([30, 60, 90] as $window): ?>
                        <option value="<?= $window ?>" <?= $window === $days ? 'selected' : '' ?>>Next <?= $window ?> days</option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-sm-auto"><button class="btn btn-primary">View</button></div>
        </form>
        <?php if (!$bookmarks): ?>
            <p><?= $days ? 'No saved scholarships in this deadline window.' : 'No scholarships saved for this profile.' ?></p>
        <?php endif; ?>
        <?php foreach ($bookmarks as $bookmark): ?>
            <?php
            $scholarshipId = (int)$bookmark['scholarship_id'];
            $active = $bookmark['status'] === 'Active';
            $dueSoon = $active && !$bookmark['rolling_deadline'] && $bookmark['days_left'] !== null
                && $bookmark['days_left'] >= 0 && $bookmark['days_left'] <= 7;
            ?>
            <article class="card p-3 my-3">
                <h2 class="h5">
                    <?php if ($active): ?>
                        <a href="scholarship_detail.php?id=<?= $scholarshipId ?>&amp;profile_id=<?= (int)$profileId ?>"><?= e($bookmark['scholarship_name']) ?></a>
                    <?php else: ?>
                        <?= e($bookmark['scholarship_name']) ?> <span class="badge text-bg-secondary">Archived</span>
                    <?php endif; ?>
                </h2>
                <p>Deadline: <?= e($bookmark['rolling_deadline'] ? 'Rolling' : ($bookmark['application_deadline'] ?? 'Unknown')) ?>
                    <?php if ($dueSoon): ?><span class="badge text-bg-warning">Due soon</span><?php endif; ?>
                </p>
                <form method="post" action="save_child_scholarship.php" class="d-flex gap-2 flex-wrap align-items-center">
                    <?= csrf_field() ?>
                    <input type="hidden" name="profile_id" value="<?= (int)$profileId ?>">
                    <input type="hidden" name="scholarship_id" value="<?= $scholarshipId ?>">
                    <input type="hidden" name="days" value="<?= e($days) ?>">
                    <label for="status-<?= $scholarshipId ?>">Application status</label>
                    <select class="form-select w-auto" id="status-<?= $scholarshipId ?>" name="application_status">
                        <?php foreach (APPLICATION_STATUSES as $status): ?>
                            <option <?= $status === $bookmark['application_status'] ? 'selected' : '' ?>><?= e($status) ?></option>
                        <?php endforeach; ?>
                    </select>
                    <button class="btn btn-outline-primary" name="action" value="status">Update status</button>
                    <button class="btn btn-outline-danger" name="action" value="remove"
                            onclick="return confirm('Remove this bookmark and its application status?')">Remove bookmark</button>
                </form>
            </article>
        <?php endforeach; ?>
    <?php endif; ?>
</main>
<?php require __DIR__ . '/../includes/footer.php'; ?>
