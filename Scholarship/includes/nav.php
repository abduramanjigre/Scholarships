<?php
$currentPage = basename($_SERVER['SCRIPT_NAME'] ?? '');
$adminPages =$adminPages = [
    'admin_dashboard.php' => 'Dashboard',
    'admin_scholarships.php' => 'Manage Scholarships',
    'admin_coverage_report.php' => 'Coverage Reports',
    'scholarship_edit.php' => 'Add Scholarship',
    'admin_providers.php' => 'Providers',
    'import.php' => 'Import Files',
    'import_history.php' => 'Import History',
    'admin_audit_log.php' => 'Audit Log',
    'admin_data_quality.php' => 'Data Quality',
];
$publicPages = [
    'index.php' => 'Home',
    'search.php' => 'Search Scholarships',
    'scholarships.php' => 'Scholarships',
    'scholarship_facts.php' => 'Scholarship Facts',
    'about.php' => 'About',
    'faq.php' => 'FAQ',
    'contact.php' => 'Contact',
];
$inAdmin = isset($adminPages[$currentPage]) || $currentPage === 'import_validation.php';
?>
<nav class="navbar navbar-expand-lg navbar-dark site-navbar" aria-label="Main navigation">
    <div class="container">
        <a class="navbar-brand" href="index.php">Pathways to Scholarships</a>
        <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#mainNavbar"
                aria-controls="mainNavbar" aria-expanded="false" aria-label="Toggle navigation">
            <span class="navbar-toggler-icon"></span>
        </button>
        <div class="collapse navbar-collapse" id="mainNavbar">
            <ul class="navbar-nav ms-auto">
                <?php foreach ($publicPages as $file => $label): ?>
                    <li class="nav-item">
                        <a class="nav-link<?= $currentPage === $file ? ' active' : '' ?>" href="<?= e($file) ?>"
                           <?= $currentPage === $file ? 'aria-current="page"' : '' ?>><?= e($label) ?></a>
                    </li>
                <?php endforeach; ?>
                <?php /* Iteration 7: show this menu only for Administrator / Super-admin. */ ?>
                <li class="nav-item dropdown">
                    <a class="nav-link dropdown-toggle<?= $inAdmin ? ' active' : '' ?>" href="#" role="button"
                       data-bs-toggle="dropdown" aria-expanded="false">Admin</a>
                    <ul class="dropdown-menu dropdown-menu-end">
                        <?php foreach ($adminPages as $file => $label): ?>
                            <li><a class="dropdown-item<?= $currentPage === $file ? ' active' : '' ?>" href="<?= e($file) ?>"><?= e($label) ?></a></li>
                        <?php endforeach; ?>
                        <li><hr class="dropdown-divider"></li>
                        <li><a class="dropdown-item" href="download_template.php">Download Import Template</a></li>
                    </ul>
                </li>
            </ul>
        </div>
    </div>
</nav>
