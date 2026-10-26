<?php
/**
 * Authentication stubs (open-first plan, rules 2 and 3).
 * Iteration 7 replaces the bodies of these two functions with real
 * session-based login and role checks; every admin page already calls them.
 */
require_once __DIR__ . '/config_loader.php';

/**
 * Returns the acting user's ID. Until Iteration 7 this is the placeholder
 * development user from config.php (dev_user_id).
 */
function current_user_id(): ?int
{
    if (!is_dev_mode()) {
        return null;
    }

    $id = filter_var(app_config()['dev_user_id'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);

    return $id === false ? null : $id;
}

/**
 * Stub: allows every request during development.
 * Iteration 7: check $_SESSION role and respond 403 / redirect to login.
 */
function require_role(array $roles): void
{
    return;
}
