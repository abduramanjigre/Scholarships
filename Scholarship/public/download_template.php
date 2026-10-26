<?php
/* FR-IMP-01: official import template (column headers = Data Science "Recommended Data Fields"). */
require_once __DIR__ . '/../includes/auth.php';
require_role(['Administrator', 'Super-admin']);
require_once __DIR__ . '/../src/import/scholarship_import.php';
header('Content-Type: text/csv; charset=utf-8');
header('Content-Disposition: attachment; filename="scholarship_import_template.csv"');
header('Cache-Control: no-store');
$out = fopen('php://output', 'wb');
fwrite($out, "\xEF\xBB\xBF");
fputcsv($out, array_values(\ScholarshipImport\Template::FIELDS));
fclose($out);
