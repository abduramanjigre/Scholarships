<?php
/*
 * Shared <head>. Pages may set before including:
 *   $pageTitle      string
 *   $useDataTables  bool   load DataTables CSS (JS is loaded by footer.php)
 */
$pageTitle = $pageTitle ?? 'Pathways to Scholarships';
$useDataTables = $useDataTables ?? false;
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="description" content="Pathways to Scholarships helps students find scholarship opportunities by state, grade level, and field of study.">
    <title><?= e($pageTitle) ?> | Pathways to Scholarships</title>
    <link rel="icon" type="image/svg+xml" href="assets/logo-mark.svg">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <?php if ($useDataTables): ?>
    <link href="https://cdn.datatables.net/2.1.8/css/dataTables.bootstrap5.min.css" rel="stylesheet">
    <?php endif; ?>
    <link href="assets/site.css" rel="stylesheet">
    <?php if (!empty($pageStylesheet)): ?>
    <link href="<?= e($pageStylesheet) ?>" rel="stylesheet">
    <?php endif; ?>
</head>
<body>
<a class="visually-hidden-focusable position-absolute top-0 start-0 p-2 bg-white" href="#main-content">Skip to main content</a>
