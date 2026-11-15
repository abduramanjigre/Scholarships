<?php

declare(strict_types=1);

require_once __DIR__ . '/../includes/app.php';
require_once __DIR__ . '/../includes/account_session.php';

// Uses the session ID, checks that the account is active,
// and applies the proposed 15-minute timeout.
$user = require_account($pdo);

$errors = [];
$firstName = $user['first_name'] ?? '';
$lastName = $user['last_name'] ?? '';
$email = $user['email'] ?? '';

$success = !empty($_SESSION['profile_updated']);
unset($_SESSION['profile_updated']);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $success = false;

    $firstName = is_string($_POST['first_name'] ?? null)
        ? trim($_POST['first_name'])
        : '';

    $lastName = is_string($_POST['last_name'] ?? null)
        ? trim($_POST['last_name'])
        : '';

    $email = is_string($_POST['email'] ?? null)
        ? trim($_POST['email'])
        : '';

    $token = is_string($_POST['csrf_token'] ?? null)
        ? $_POST['csrf_token']
        : null;

    if (!verify_csrf($token)) {
        $errors[] = 'Your form expired. Please refresh and try again.';
    }

    if ($firstName === '' || strlen($firstName) > 100) {
        $errors[] = 'Enter a first name of 100 characters or fewer.';
    }

    if ($lastName === '' || strlen($lastName) > 100) {
        $errors[] = 'Enter a last name of 100 characters or fewer.';
    }

    if (
        strlen($email) > 255
        || !filter_var($email, FILTER_VALIDATE_EMAIL)
    ) {
        $errors[] = 'Enter a valid email address.';
    }

    if (!$errors) {
        try {
            $statement = $pdo->prepare(
                "UPDATE users
                 SET first_name = ?, last_name = ?, email = ?
                 WHERE user_id = ? AND status = 'Active'"
            );

            $statement->execute([
                $firstName,
                $lastName,
                $email,
                (int) $user['user_id'],
            ]);

            $_SESSION['profile_updated'] = true;
            header('Location: profile.php');
            exit;
        } catch (PDOException $error) {
            error_log('Profile update error: ' . $error->getMessage());

            if ($error->getCode() === '23000') {
                $errors[] = 'That email may already be used by another account.';
            } else {
                $errors[] = 'Your profile could not be updated. Please try again.';
            }
        }
    }
}

$pageTitle = 'My profile';

require __DIR__ . '/../includes/header.php';
require __DIR__ . '/../includes/nav.php';
require __DIR__ . '/../includes/dev_banner.php';
?>

<main class="container py-5">
    <h1>My profile</h1>
    <p>Update your account information.</p>

    <?php if ($success): ?>
        <div class="alert alert-success" role="alert">
            Your profile was updated.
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
            <label class="form-label" for="first_name">First name</label>
            <input class="form-control" id="first_name" name="first_name"
                   value="<?= e($firstName) ?>" maxlength="100" required>
        </div>

        <div class="mb-3">
            <label class="form-label" for="last_name">Last name</label>
            <input class="form-control" id="last_name" name="last_name"
                   value="<?= e($lastName) ?>" maxlength="100" required>
        </div>

        <div class="mb-3">
            <label class="form-label" for="email">Email</label>
            <input class="form-control" id="email" name="email"
                   type="email" value="<?= e($email) ?>"
                   maxlength="255" required>
        </div>

        <button class="btn btn-primary" type="submit">Save changes</button>
        <a class="ms-3" href="change_password.php">Change password</a>
    </form>
</main>

<?php require __DIR__ . '/../includes/footer.php'; ?>