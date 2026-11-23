<?php
require_once __DIR__ . '/auth.php';

$navUser = current_user();
$navRole = $navUser['role_name'] ?? 'Visitor';

$superPages = [
    'super_admin_dashboard.php' => 'Super-admin Dashboard',
    'admin_users.php' => 'User Management',
    'admin_reference_data.php' => 'Reference Data',
    'admin_audit_log.php' => 'Audit Log',
];

$currentPage = basename($_SERVER['SCRIPT_NAME'] ?? '');

$adminPages = [
    'admin_dashboard.php' => 'Dashboard',
    'admin_scholarships.php' => 'Manage Scholarships',
    'admin_coverage_report.php' => 'Coverage Reports',
    'scholarship_edit.php' => 'Add Scholarship',
    'admin_providers.php' => 'Providers',
    'import.php' => 'Import Files',
    'import_history.php' => 'Import History',
    'admin_data_quality.php' => 'Data Quality',
];

$publicPages = [
    'index.php' => 'Home',
    'search.php' => 'Search',
    'scholarships.php' => 'Scholarships',
    'scholarship_facts.php' => 'Facts',
    'about.php' => 'About',
    'faq.php' => 'FAQ',
    'contact.php' => 'Contact',
];

$inAdmin = isset($adminPages[$currentPage]) 
    || $currentPage === 'import_validation.php';
?>

<nav class="navbar navbar-expand-xl navbar-dark site-navbar"
     aria-label="Main navigation">

    <div class="container">

        <a class="navbar-brand d-flex align-items-center gap-2" href="index.php">
            <img src="assets/logo-mark.svg" alt="" width="40" height="40" class="brand-logo">
            <span>Pathways to Scholarships</span>
        </a>

        <button class="navbar-toggler" type="button"
                data-bs-toggle="collapse"
                data-bs-target="#mainNavbar"
                aria-controls="mainNavbar"
                aria-expanded="false"
                aria-label="Toggle navigation">

            <span class="navbar-toggler-icon"></span>
        </button>

        <div class="collapse navbar-collapse" id="mainNavbar">

            <ul class="navbar-nav ms-auto">

                <!-- Public navigation -->
                <?php foreach ($publicPages as $file => $label): ?>

                    <li class="nav-item">
                        <a class="nav-link<?= $currentPage === $file ? ' active' : '' ?>"
                           href="<?= e($file) ?>"
                           <?= $currentPage === $file ? 'aria-current="page"' : '' ?>>

                            <?= e($label) ?>

                        </a>
                    </li>

                <?php endforeach; ?>


                <!-- Administrator navigation -->
                <?php if (in_array($navRole, ['Administrator', 'Super-admin'], true)): ?>

                    <li class="nav-item dropdown">

                        <a class="nav-link dropdown-toggle<?= $inAdmin ? ' active' : '' ?>"
                           href="#"
                           role="button"
                           data-bs-toggle="dropdown"
                           aria-expanded="false">
                            Admin
                        </a>

                        <ul class="dropdown-menu dropdown-menu-end">

                            <?php foreach ($adminPages as $file => $label): ?>

                                <li>
                                    <a class="dropdown-item<?= $currentPage === $file ? ' active' : '' ?>"
                                       href="<?= e($file) ?>">

                                        <?= e($label) ?>

                                    </a>
                                </li>

                            <?php endforeach; ?>

                            <li>
                                <hr class="dropdown-divider">
                            </li>

                            <li>
                                <a class="dropdown-item" href="download_template.php">
                                    Download Import Template
                                </a>
                            </li>

                        </ul>

                    </li>

                <?php endif; ?>


                <!-- Super-admin navigation -->
                <?php if ($navRole === 'Super-admin'): ?>

                    <li class="nav-item dropdown">

                        <a class="nav-link dropdown-toggle<?= isset($superPages[$currentPage]) ? ' active' : '' ?>"
                           href="#"
                           role="button"
                           data-bs-toggle="dropdown"
                           aria-expanded="false">
                            Super-admin
                        </a>

                        <ul class="dropdown-menu dropdown-menu-end">

                            <?php foreach ($superPages as $file => $label): ?>

                                <li>
                                    <a class="dropdown-item<?= $currentPage === $file ? ' active' : '' ?>"
                                       href="<?= e($file) ?>">

                                        <?= e($label) ?>

                                    </a>
                                </li>

                            <?php endforeach; ?>

                        </ul>

                    </li>

                <?php endif; ?>


                <!-- Account navigation -->
                <?php if ($navUser): ?>

                    <li class="nav-item dropdown">

                        <a class="nav-link dropdown-toggle"
                           href="#"
                           role="button"
                           data-bs-toggle="dropdown"
                           aria-expanded="false">
                            My Account
                        </a>

                        <ul class="dropdown-menu dropdown-menu-end">

                            <li>
                                <span class="dropdown-item-text account-email">
                                    <?= e($navUser['email']) ?>
                                </span>
                            </li>

                            <li>
                                <span class="dropdown-item-text account-role">
                                    Role: <?= e($navRole) ?>
                                </span>
                            </li>

                            <li>
                                <hr class="dropdown-divider">
                            </li>
                            <?php if ($navRole === 'Student'): ?>
                                <li>
                                    <a class="dropdown-item" href="student_profile.php">
                                        Student Profile
                                    </a>
                                </li>
                                <li>
                                    <a class="dropdown-item" href="my_matches.php">
                                        My Matches
                                    </a>
                                </li>
                            <?php elseif ($navRole === 'Parent'): ?>
                                <li><a class="dropdown-item" href="parent_dashboard.php">Parent Dashboard</a></li>
                            <?php endif; ?>

                            <?php if (in_array($navRole, ['Student', 'Parent'], true)): ?>
                                <li><a class="dropdown-item" href="saved_scholarships.php">Saved Scholarships</a></li>
                            <?php endif; ?>

                            <?php if (is_file(__DIR__ . '/../public/profile.php')): ?>

                                <li>
                                    <a class="dropdown-item" href="profile.php">
                                        Profile
                                    </a>
                                </li>

                            <?php endif; ?>

                            <li>
                                <form method="post" action="logout.php">

                                    <?= csrf_field() ?>

                                    <button class="dropdown-item logout-button"
                                            type="submit">
                                        Log out
                                    </button>

                                </form>
                            </li>

                        </ul>

                    </li>

                <?php else: ?>

                    <!-- Visitor navigation -->

                    <li class="nav-item">
                        <a class="nav-link<?= $currentPage === 'login.php' ? ' active' : '' ?>"
                           href="login.php">
                            Log in
                        </a>
                    </li>

                    <li class="nav-item">
                        <a class="nav-link<?= $currentPage === 'register.php' ? ' active' : '' ?>"
                           href="register.php">
                            Register
                        </a>
                    </li>

                <?php endif; ?>

            </ul>

        </div>

    </div>

</nav>
