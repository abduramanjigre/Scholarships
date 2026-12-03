<?php

declare(strict_types=1);

require_once __DIR__ . '/../includes/app.php';

$errors = [];
$email = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = is_string($_POST['email'] ?? null)
        ? trim($_POST['email'])
        : '';

    $password = is_string($_POST['password'] ?? null)
        ? $_POST['password']
        : '';

    $token = is_string($_POST['csrf_token'] ?? null)
        ? $_POST['csrf_token']
        : null;

    if (!verify_csrf($token)) {
        $errors[] = 'Your form expired. Please refresh and try again.';
    }

    if ($email === '' || $password === '') {
        $errors[] = 'Enter your email and password.';
    }

    if (!$errors) {
        try {
            $statement = $pdo->prepare(
                'SELECT user_id, password_hash, status
                 FROM users
                 WHERE email = ?'
            );

            $statement->execute([$email]);
            $user = $statement->fetch(PDO::FETCH_ASSOC);

            if (
                !$user
                || $user['status'] !== 'Active'
                || !password_verify($password, $user['password_hash'])
            ) {
                $errors[] = 'Invalid email or password.';
            } else {
                // Start a fresh session ID after authentication.
                session_regenerate_id(true);

                // Clear any previous session data.
                $_SESSION = [];

                $_SESSION['user_id'] = (int) $user['user_id'];
                $_SESSION['last_activity'] = time();

                log_auth_event($pdo, (int) $user['user_id'], 'login');

                // A temporary password set by a Super-admin must be replaced first (FR-SA-03).
                if (user_must_change_password($pdo, (int) $user['user_id'])) {
                    header('Location: change_password.php');
                    exit;
                }

                header('Location: ' . match (current_user_role()) {
                    'Super-admin' => 'super_admin_dashboard.php',
                    'Administrator' => 'admin_dashboard.php',
                    default => 'index.php',
                });
                exit;
            }
        } catch (Throwable $error) {
            error_log('Login error: ' . $error->getMessage());
            $errors[] = 'Login is unavailable. Please try again later.';
        }
    }
}

$pageTitle = 'Log in';

require __DIR__ . '/../includes/header.php';
require __DIR__ . '/../includes/nav.php';
require __DIR__ . '/../includes/dev_banner.php';
?>

<main class="container py-5">
    <h1>Log in</h1>

    <?php if ($errors): ?>
        <div class="alert alert-danger" role="alert">
            <ul class="mb-0">
                <?php foreach ($errors as $error): ?>
                    <li><?= e($error) ?></li>
                <?php endforeach; ?>
            </ul>
        </div>
    <?php endif; ?>

    <form method="post" class="col-lg-6">
        <?= csrf_field() ?>

        <div class="mb-3">
            <label class="form-label" for="email">Email</label>
            <input class="form-control" id="email" name="email"
                   type="email" value="<?= e($email) ?>"
                   autocomplete="username" required>
        </div>

        <div class="mb-3">
            <label class="form-label" for="password">Password</label>
            <input class="form-control" id="password" name="password"
                   type="password" autocomplete="current-password" required>
        </div>

        <button class="btn btn-primary" type="submit">Log in</button>
        <a class="ms-3" href="register.php">Create an account</a>
    </form>
</main>

<?php require __DIR__ . '/../includes/footer.php'; ?>
