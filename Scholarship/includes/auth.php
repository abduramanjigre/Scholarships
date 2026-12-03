<?php
/** Shared session-based authentication and role enforcement. */
require_once __DIR__ . '/security.php';
require_once __DIR__ . '/db.php';

function current_user(): ?array
{
    $id = (int) ($_SESSION['user_id'] ?? 0);
    if ($id <= 0) return null;
    if (time() - (int) ($_SESSION['last_activity'] ?? 0) >= 1800) {
        $_SESSION = [];
        return null;
    }
    $stmt = db()->prepare("SELECT u.user_id, u.first_name, u.last_name, u.email, r.role_name FROM users u JOIN roles r USING (role_id) WHERE u.user_id = ? AND u.status = 'Active'");
    $stmt->execute([$id]);
    $user = $stmt->fetch();
    if (!$user) {
        $_SESSION = [];
        return null;
    }
    $_SESSION['last_activity'] = time();
    return $user;
}

function current_user_id(): ?int
{
    $user = current_user();
    return $user ? (int) $user['user_id'] : null;
}

function current_user_role(): string
{
    return current_user()['role_name'] ?? 'Visitor';
}

function require_role(array $roles): void
{
    $user = current_user();
    if (!$user && !in_array('Visitor', $roles, true)) {
        header('Location: login.php');
        exit;
    }
    if (!in_array($user['role_name'] ?? 'Visitor', $roles, true)) {
        http_response_code(403);
        exit('Forbidden: you do not have permission to access this page.');
    }
}

/**
 * True when the users table has the must_change_password column (FR-SA-03).
 * Older databases without the v1.0 migration keep working; the forced change is simply skipped.
 */
function password_change_supported(PDO $pdo): bool
{
    static $supported = null;
    if ($supported === null) {
        try {
            $supported = (bool) $pdo->query("SHOW COLUMNS FROM users LIKE 'must_change_password'")->fetch();
        } catch (Throwable $error) {
            $supported = false;
        }
    }
    return $supported;
}

/** True when the user was given a temporary password and has not replaced it yet. */
function user_must_change_password(PDO $pdo, int $userId): bool
{
    if ($userId <= 0 || !password_change_supported($pdo)) {
        return false;
    }
    $stmt = $pdo->prepare('SELECT must_change_password FROM users WHERE user_id = ?');
    $stmt->execute([$userId]);
    return (int) $stmt->fetchColumn() === 1;
}

/**
 * Send a user with a temporary password to the change-password page before
 * they can use any other page (FR-SA-03). Runs from app.php, before any output.
 */
function enforce_password_change(PDO $pdo): void
{
    $userId = (int) ($_SESSION['user_id'] ?? 0);
    $page = basename($_SERVER['SCRIPT_NAME'] ?? '');
    if ($userId <= 0 || PHP_SAPI === 'cli' || in_array($page, ['change_password.php', 'logout.php'], true)) {
        return;
    }
    if (user_must_change_password($pdo, $userId)) {
        header('Location: change_password.php');
        exit;
    }
}

/** Record a sign-in event in the audit log (FR-SA-05). Never blocks login. */
function log_auth_event(PDO $pdo, int $userId, string $action): void
{
    try {
        $pdo->prepare('INSERT INTO audit_log (user_id, action, table_name, record_id, details) VALUES (?, ?, ?, ?, ?)')
            ->execute([$userId, $action, 'users', $userId, '']);
    } catch (Throwable $error) {
        error_log('Audit log write failed: ' . $error->getMessage());
    }
}
