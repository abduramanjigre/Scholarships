<?php

declare(strict_types=1);

/**
 * Require an active account for profile-related pages.
 *
 * This is a starting point for integration with the team's shared
 * authentication and inactivity-timeout code.
 */
function require_account(PDO $pdo): array
{
    $userId = filter_var(
        $_SESSION['user_id'] ?? null,
        FILTER_VALIDATE_INT,
        ['options' => ['min_range' => 1]]
    );

    $lastActivity = $_SESSION['last_activity'] ?? null;
    $timeoutSeconds = 15 * 60;

    if (
        $userId === false
        || !is_int($lastActivity)
        || time() - $lastActivity > $timeoutSeconds
    ) {
        $_SESSION = [];
        session_regenerate_id(true);

        header('Location: login.php');
        exit;
    }

    $statement = $pdo->prepare(
        "SELECT user_id, first_name, last_name, email, status
         FROM users
         WHERE user_id = ?"
    );
    $statement->execute([$userId]);

    $user = $statement->fetch(PDO::FETCH_ASSOC);

    if (!$user || $user['status'] !== 'Active') {
        $_SESSION = [];
        session_regenerate_id(true);

        header('Location: login.php');
        exit;
    }

    $_SESSION['last_activity'] = time();

    return $user;
}