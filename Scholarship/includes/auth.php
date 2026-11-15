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
