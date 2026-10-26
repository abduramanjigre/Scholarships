<?php
/**
 * Shared PDO connection. Every page uses $pdo from here (or db()).
 */
require_once __DIR__ . '/config_loader.php';

function db(): PDO
{
    static $pdo = null;

    if ($pdo === null) {
        $config = app_config();
        $dsn = 'mysql:host=' . $config['db_host']
             . ';port=' . $config['db_port']
             . ';dbname=' . $config['db_name']
             . ';charset=utf8mb4';
        try {
            $pdo = new PDO($dsn, $config['db_user'], $config['db_pass'], [
                PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES => false,
            ]);
        } catch (PDOException $e) {
            error_log('DB connection failed: ' . $e->getMessage());
            http_response_code(500);
            if (is_dev_mode()) {
                exit('Database connection failed: ' . htmlspecialchars($e->getMessage(), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'));
            }
            exit('Database connection failed. Please try again later.');
        }
    }

    return $pdo;
}

$pdo = db();
