<?php
require_once __DIR__ . '/../includes/app.php';
require_role(['Administrator', 'Super-admin']);

$pageTitle = 'Admin Dashboard';
$dashboardIsAdmin = true;
require __DIR__ . '/../includes/scholarship_dashboard.php';
