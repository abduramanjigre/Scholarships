<?php if ($bookmarkProfiles): ?>
    <?php
    $bookmarkQuery = $pdo->prepare(
        'SELECT ps.profile_id, ps.scholarship_id
         FROM profile_saved_scholarships ps
         JOIN student_profiles sp ON sp.profile_id = ps.profile_id
         WHERE sp.owner_user_id = ?'
    );
    $bookmarkQuery->execute([current_user_id()]);
    $requestedBookmarkProfile = positive_int($_GET['profile_id'] ?? null);
    $bookmarksByProfile = [];
    foreach ($bookmarkQuery as $bookmark) {
        $bookmarksByProfile[$bookmark['profile_id']][] = (int)$bookmark['scholarship_id'];
    }
    ?>
    <div class="my-3">
        <label class="form-label" for="bookmark-profile">Save scholarships for</label>
        <select class="form-select" id="bookmark-profile" data-csrf="<?= e(csrf_token()) ?>">
            <?php foreach ($bookmarkProfiles as $bookmarkProfile): ?>
                <option value="<?= (int)$bookmarkProfile['profile_id'] ?>"
                        <?= $requestedBookmarkProfile === (int)$bookmarkProfile['profile_id'] ? 'selected' : '' ?>
                        data-saved="<?= e(json_encode($bookmarksByProfile[$bookmarkProfile['profile_id']] ?? [])) ?>">
                    <?= e($bookmarkProfile['student_name']) ?>
                </option>
            <?php endforeach; ?>
        </select>
        <p class="small mt-2 mb-1" id="bookmark-message" role="status"></p>
        <a href="saved_scholarships.php" id="bookmark-dashboard">View saved scholarships</a>
        <noscript><p>Enable JavaScript to save scholarships from this page.</p></noscript>
    </div>
    <script src="assets/profile_bookmarks.js" defer></script>
<?php elseif (in_array(current_user_role(), ['Student', 'Parent'], true)): ?>
    <p><a href="<?= current_user_role() === 'Parent' ? 'child_add.php' : 'student_profile.php' ?>">Create a profile to save scholarships</a></p>
<?php endif; ?>
