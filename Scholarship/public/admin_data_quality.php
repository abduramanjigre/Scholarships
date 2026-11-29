<?php

declare(strict_types=1);

require_once __DIR__ . '/../includes/app.php';
require_once __DIR__ . '/../includes/data_quality.php';

require_role(['Administrator', 'Super-admin']);

$expired = find_expired_scholarships($pdo);
$stale = find_stale_scholarships($pdo);
$missing = find_missing_fields($pdo);
$pageTitle = 'Data Quality';
$duplicates = find_possible_duplicates($pdo);

require __DIR__ . '/../includes/header.php';
require __DIR__ . '/../includes/nav.php';
require __DIR__ . '/../includes/dev_banner.php';
?>

<main class="container py-5 data-quality">
    <h1>Data Quality</h1>
    <p class="text-muted">
        Review active scholarships that may need attention.
    </p>

    <div class="row g-3 mb-4">
        <div class="col-md-6">
            <div class="card h-100">
                <div class="card-body">
                    <h2 class="h5">Expired deadlines</h2>
                    <p class="display-6"><?= count($expired) ?></p>
                </div>
            </div>
        </div>

        <div class="col-md-6">
            <div class="card h-100">
                <div class="card-body">
                    <h2 class="h5">Stale verification</h2>
                    <p class="display-6"><?= count($stale) ?></p>
                    <p class="text-muted mb-0">Older than six months</p>
                </div>
            </div>
        </div>
        <div class="col-md-6">
            <div class="card h-100">
                <div class="card-body">
                    <h2 class="h5">Missing information</h2>
                    <p class="display-6"><?= count($missing) ?></p>
                    <p class="text-muted mb-0">Records to review</p>
                </div>
            </div>
        </div>

        <div class="col-md-6">
            <div class="card h-100">
                <div class="card-body">
                    <h2 class="h5">Possible duplicates</h2>
                    <p class="display-6"><?= count($duplicates) ?></p>
                    <p class="text-muted mb-0">Pairs to review</p>
                </div>
            </div>
        </div>
    </div>

    <section class="mb-5">
        <h2 class="h4">Expired deadlines</h2>

        <?php if (!$expired): ?>
            <p>No expired fixed deadlines found.</p>
        <?php else: ?>
            <ul>
                <?php foreach ($expired as $scholarship): ?>
                    <li>
                    <a href="scholarship_edit.php?id=<?= (int) $scholarship['scholarship_id'] ?>">
    <?= e($scholarship['scholarship_name']) ?>
</a>
                        — <?= e($scholarship['provider_name']) ?>
                        — Deadline: <?= e($scholarship['application_deadline']) ?>
                    </li>
                <?php endforeach; ?>
            </ul>
        <?php endif; ?>
    </section>

    <section>
        <h2 class="h4">Stale verification</h2>

        <?php if (!$stale): ?>
            <p>No verification dates older than six months found.</p>
        <?php else: ?>
            <ul>
                <?php foreach ($stale as $scholarship): ?>
                    <li>
                    <a href="scholarship_edit.php?id=<?= (int) $scholarship['scholarship_id'] ?>">
    <?= e($scholarship['scholarship_name']) ?>
</a>
                        — <?= e($scholarship['provider_name']) ?>
                        — Verified: <?= e($scholarship['verification_date']) ?>
                    </li>
                <?php endforeach; ?>
            </ul>
        <?php endif; ?>
    </section>

<section class="mt-5">
        <h2 class="h4">
            Missing information (<?= count($missing) ?>)
        </h2>

        <?php if (!$missing): ?>
            <p>No missing information found in the fields checked.</p>
        <?php else: ?>
            <ul>
                <?php foreach ($missing as $scholarship): ?>
                    <?php
                    $reasons = [];

                    if ($scholarship['missing_url']) {
                        $reasons[] = 'Official URL';
                    }
                    if ($scholarship['missing_state']) {
                        $reasons[] = 'State';
                    }
                    if ($scholarship['missing_grades']) {
                        $reasons[] = 'Grade levels';
                    }
                    if ($scholarship['missing_fields']) {
                        $reasons[] = 'Field of study';
                    }
                    ?>
                    <li>
                    <a href="scholarship_edit.php?id=<?= (int) $scholarship['scholarship_id'] ?>">
    <?= e($scholarship['scholarship_name']) ?>
</a>
                        — Missing: <?= e(implode(', ', $reasons)) ?>
                    </li>
                <?php endforeach; ?>
            </ul>
        <?php endif; ?>
    </section>
    <section class="mt-5">
        <h2 class="h4">
            Possible duplicates (<?= count($duplicates) ?> pairs)
        </h2>
        <p class="text-muted">
            Same provider, similar names, and different URLs.
            Review each pair before making changes.
        </p>

        <?php if (!$duplicates): ?>
            <p>No possible duplicate pairs found.</p>
        <?php else: ?>
            <ul>
                <?php foreach ($duplicates as $pair): ?>
                    <li class="mb-3">
                        <strong><?= e($pair['provider_name']) ?></strong><br>
                        <a href="scholarship_edit.php?id=<?= (int) $pair['first_id'] ?>">
                         <?= e($pair['first_name']) ?>
</a>
                        — <?= e($pair['first_url']) ?><br>
                        <a href="scholarship_edit.php?id=<?= (int)$pair['second_id'] ?>">
                        <?= e($pair['second_name']) ?>
                </a>

                        — <?= e($pair['second_url']) ?><br>
                        Name similarity: <?= e((string) $pair['similarity']) ?>%
                    </li>
                <?php endforeach; ?>
            </ul>
        <?php endif; ?>
    </section>
     </main>
<?php require __DIR__ . '/../includes/footer.php'; ?>