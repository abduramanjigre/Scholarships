<?php
/**
 * One include for every page: session + escaping + CSRF, DB connection,
 * auth stubs and shared helpers. Pages: require_once __DIR__ . '/../includes/app.php';
 */
require_once __DIR__ . '/security.php';
require_once __DIR__ . '/db.php';
require_once __DIR__ . '/auth.php';
require_once __DIR__ . '/admin_helpers.php';

enforce_password_change($pdo);
