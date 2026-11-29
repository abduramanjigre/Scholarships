<?php
require_once __DIR__ . '/../includes/app.php';
require_role(['Administrator', 'Super-admin']);
require_once __DIR__ . '/../includes/admin_usage.php';

$usageReports = null;
try {
    $usageReports = admin_usage_reports($pdo);
} catch (PDOException $error) {
    error_log('Admin usage statistics failed: ' . $error->getMessage());
}

$pageTitle = 'Admin Dashboard';
$dashboardIsAdmin = true;
require __DIR__ . '/../includes/scholarship_dashboard.php';
