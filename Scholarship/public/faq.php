<?php
require_once __DIR__ . '/../includes/app.php';
$pageTitle = 'FAQ';
require __DIR__ . '/../includes/header.php';
require __DIR__ . '/../includes/nav.php';
require __DIR__ . '/../includes/dev_banner.php';
?>
<header class="page-hero"><div class="container"><h1 class="fw-bold mb-2">Frequently Asked Questions</h1><p class="lead mb-0">Answers about scholarships and using Pathways to Scholarships.</p></div></header>
<main id="main-content" class="container py-5" style="max-width: 900px;">
    <div class="accordion" id="faqAccordion">
        <?php
        $faqs = [
            ['What is Pathways to Scholarships?', 'It is a scholarship discovery platform that helps students find and review educational funding opportunities.'],
            ['Who can use this platform?', 'Students and families can browse scholarship information and identify opportunities that may fit a student’s needs.'],
            ['How do I check scholarship eligibility?', 'Use the search filters and review the eligibility requirements shown for each scholarship. Always confirm the final requirements with the official provider.'],
            ['How do I apply for a scholarship?', 'Open the official scholarship page from the listing and follow the provider’s application instructions.'],
            ['Where can I find application deadlines?', 'Deadlines are shown in scholarship listings when available. Verify the date on the official provider page before applying.'],
            ['What should I do if information is incorrect?', 'Use the Contact page to report the issue and verify the scholarship information directly with the official provider.'],
        ];
        foreach ($faqs as $i => [$question, $answer]): $id = 'faq' . $i;
        ?>
        <div class="accordion-item faq-item mb-3 overflow-hidden">
            <h2 class="accordion-header"><button class="accordion-button <?= $i ? 'collapsed' : '' ?>" type="button" data-bs-toggle="collapse" data-bs-target="#<?= $id ?>" aria-expanded="<?= $i ? 'false' : 'true' ?>" aria-controls="<?= $id ?>"><?= e($question) ?></button></h2>
            <div id="<?= $id ?>" class="accordion-collapse collapse <?= $i ? '' : 'show' ?>" data-bs-parent="#faqAccordion"><div class="accordion-body"><?= e($answer) ?></div></div>
        </div>
        <?php endforeach; ?>
    </div>
</main>
<?php require __DIR__ . '/../includes/footer.php'; ?>
