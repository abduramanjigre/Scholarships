<?php
/**
 * Security helpers: session, output escaping, CSRF.
 */
if (session_status() === PHP_SESSION_NONE) {
    session_start([
        'cookie_httponly' => true,
        'cookie_secure' => !empty($_SERVER['HTTPS']) && strtolower($_SERVER['HTTPS']) !== 'off',
        'cookie_samesite' => 'Lax',
        'use_strict_mode' => true,
    ]);
}

/** Escape output for HTML. Accepts numbers too. */
function e($value): string
{
    return htmlspecialchars((string)($value ?? ''), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function csrf_token(): string
{
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

/** Hidden input for forms. */
function csrf_field(): string
{
    return '<input type="hidden" name="csrf_token" value="' . e(csrf_token()) . '">';
}

function verify_csrf(mixed $token): bool
{
    if (!is_string($token) || $token === '' || empty($_SESSION['csrf_token'])) {
        return false;
    }
    return hash_equals($_SESSION['csrf_token'], $token);
}

function safe_http_url(string $url): ?string
{
    $parts = parse_url($url);
    return is_array($parts) && !empty($parts['host'])
        && in_array(strtolower($parts['scheme'] ?? ''), ['http', 'https'], true) ? $url : null;
}

/**
 * Message safe to show users. Validation messages (InvalidArgumentException /
 * RuntimeException) are shown as-is; database and other errors are logged and
 * replaced with a generic message so SQL details never reach the browser.
 */
function user_error_message(Throwable $e): string
{
    if ($e instanceof PDOException || !($e instanceof InvalidArgumentException || $e instanceof RuntimeException)) {
        error_log(get_class($e) . ': ' . $e->getMessage() . ' in ' . $e->getFile() . ':' . $e->getLine());
        return 'Something went wrong while saving. Nothing was changed. If this keeps happening, contact the developer.';
    }
    return $e->getMessage();
}

/** Store a one-time message to show after a redirect. */
function flash(string $type, string $message): void
{
    $_SESSION['flash'][] = ['type' => $type, 'message' => $message];
}

function take_flashes(): array
{
    $messages = $_SESSION['flash'] ?? [];
    unset($_SESSION['flash']);
    return $messages;
}
