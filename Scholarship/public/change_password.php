<?php

declare(strict_types=1);

require_once __DIR__ . '/../includes/app.php';
require_once __DIR__ . '/../includes/account_session.php';

$user = require_account($pdo);

$errors = [];
$mustChange = user_must_change_password($pdo, (int) $user['user_id']);
$success = !empty($_SESSION['password_updated']);
unset($_SESSION['password_updated']);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $success = false;

    $currentPassword = is_string($_POST['current_password'] ?? null)
        ? $_POST['current_password']
        : '';

    $newPassword = is_string($_POST['new_password'] ?? null)
        ? $_POST['new_password']
        : '';

    $confirmation = is_string($_POST['confirm_password'] ?? null)
        ? $_POST['confirm_password']
        : '';

    $token = is_string($_POST['csrf_token'] ?? null)
        ? $_POST['csrf_token']
        : null;

    if (!verify_csrf($token)) {
        $errors[] = 'Your form expired. Please refresh and try again.';
    }

    if ($currentPassword === '') {
        $errors[] = 'Enter your current password.';
    }

    if (strlen($newPassword) < 12 || strlen($newPassword) > 72) {
        $errors[] = 'Your new password must be 12 to 72 bytes long.';
    }

    if ($newPassword !== $confirmation) {
        $errors[] = 'The new passwords do not match.';
    }

    if (!$errors) {
        try {
            $statement = $pdo->prepare(
                "SELECT password_hash
                 FROM users
                 WHERE user_id = ? AND status = 'Active'"
            );
            $statement->execute([(int) $user['user_id']]);
            $currentHash = $statement->fetchColumn();

            if (!$currentHash || !password_verify($currentPassword, $currentHash)) {
                $errors[] = 'Your current password is incorrect.';
            } else {
                $newHash = password_hash($newPassword, PASSWORD_DEFAULT);

                if ($newHash === false) {
                    throw new RuntimeException('Could not hash new password.');
                }

                // Only update if the account is still active and the
                // password has not changed since it was checked.
                // Replacing the password also clears a temporary-password flag (FR-SA-03).
                $update = $pdo->prepare(
                    "UPDATE users
                     SET password_hash = ?"
                     . (password_change_supported($pdo) ? ', must_change_password = 0' : '') . "
                     WHERE user_id = ?
                       AND status = 'Active'
                       AND password_hash = ?"
                );
                $update->execute([
                    $newHash,
                    (int) $user['user_id'],
                    $currentHash,
                ]);

                if ($update->rowCount() !== 1) {
                    $errors[] = 'Your password could not be updated. Please try again.';
                } else {
                    session_regenerate_id(true);
                    $_SESSION['password_updated'] = true;

                    header('Location: change_password.php');
                    exit;
                }
            }
        } catch (Throwable $error) {
            error_log('Password change error: ' . $error->getMessage());
            $errors[] = 'Your password could not be updated. Please try again.';
        }
    }
}

$pageTitle = 'Change password';

require __DIR__ . '/../includes/header.php';
require __DIR__ . '/../includes/nav.php';
require __DIR__ . '/../includes/dev_banner.php';
?>

<main class="container py-5">
    <h1>Change password</h1>

    <?php if ($mustChange && !$success): ?>
        <div class="alert alert-warning" role="alert">
            Your password was reset by an administrator. Please choose a new password before continuing.
            Enter the temporary password you were given as your current password.
        </div>
    <?php endif; ?>

    <?php if ($success): ?>
        <div class="alert alert-success" role="alert">
            Your password was updated.
        </div>
    <?php endif; ?>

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
            <label class="form-label" for="current_password">
                Current password
            </label>
            <input class="form-control" id="current_password"
                   name="current_password" type="password"
                   autocomplete="current-password" required>
        </div>

        <div class="mb-3">
            <label class="form-label" for="new_password">New password</label>
            <input class="form-control" id="new_password"
                   name="new_password" type="password"
                   minlength="12" maxlength="72"
                   autocomplete="new-password" required>
            <div class="form-text">Use at least 12 characters.</div>
        </div>

        <div class="mb-3">
            <label class="form-label" for="confirm_password">
                Confirm new password
            </label>
            <input class="form-control" id="confirm_password"
                   name="confirm_password" type="password"
                   minlength="12" maxlength="72"
                   autocomplete="new-password" required>
        </div>

        <button class="btn btn-primary" type="submit">
            Change password
        </button>

        <a class="ms-3" href="profile.php">Back to profile</a>
    </form>
    <script>
    const newPassword = document.getElementById('new_password');
    const confirmation = document.getElementById('confirm_password');

    function checkNewPasswords() {
        if (confirmation.value !== '' && newPassword.value !== confirmation.value) {
            confirmation.setCustomValidity('The new passwords do not match.');
        } else {
            confirmation.setCustomValidity('');
        }
    }

    newPassword.addEventListener('input', checkNewPasswords);
    confirmation.addEventListener('input', checkNewPasswords);
</script>
</main>

<?php require __DIR__ . '/../includes/footer.php'; ?>