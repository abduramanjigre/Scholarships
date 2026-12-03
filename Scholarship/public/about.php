<?php
require_once __DIR__ . '/../includes/app.php';
$pageTitle = 'About';
require __DIR__ . '/../includes/header.php';
require __DIR__ . '/../includes/nav.php';
require __DIR__ . '/../includes/dev_banner.php';
?>
<header class="page-hero"><div class="container"><h1 class="fw-bold mb-2">About Us</h1><p class="lead mb-0">Helping students discover educational funding opportunities.</p></div></header>
<main id="main-content" class="container py-5" style="max-width: 900px;">
    <section class="content-card mb-4"><h2 class="h4">Our Purpose</h2><p class="mb-0">Pathways to Scholarships helps students and families discover scholarship opportunities and understand the information needed to decide which opportunities may be a good fit.</p></section>
    <section class="content-card mb-4"><h2 class="h4">Our Mission</h2><p class="mb-0">Our mission is to make scholarship information easier to find by organizing opportunities around useful criteria such as state, grade level, and field of study.</p></section>
    <section class="content-card mb-4"><h2 class="h4">What We Offer</h2><ul class="mb-0"><li>Searchable scholarship opportunities</li><li>Eligibility and award information</li><li>Application deadlines and requirements</li><li>Links to official scholarship providers for verification and applications</li></ul></section>
    <?php $repoUrl = 'https://github.com/abduramanjigre/Scholarships'; ?>
    <section class="content-card"><h2 class="h4">Source Code</h2><p>Pathways to Scholarships was built by Abdurahman Jigre, Hassan Hussein and Ubah Mohamed for ICS 325 Web Application Development at Metropolitan State University (Fall 2026). The full source code is on GitHub:</p><p class="mb-0"><a href="<?= e($repoUrl) ?>" target="_blank" rel="noopener noreferrer"><?= e($repoUrl) ?></a></p></section>
</main>
<?php require __DIR__ . '/../includes/footer.php'; ?>
