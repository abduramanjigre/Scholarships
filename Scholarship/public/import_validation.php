<?php
require_once __DIR__ . '/../includes/app.php';
require_role(['Administrator', 'Super-admin']);

$pageTitle = 'Import Validation Report';

// Either one batch (?batch=ID from Import History) or the batches from the last upload.
$last = $_SESSION['last_import'] ?? ['batch_ids' => [], 'failures' => []];
$batchParam = positive_int($_GET['batch'] ?? null);
$ids = $batchParam ? [$batchParam] : array_map('intval', $last['batch_ids']);
$failures = $batchParam ? [] : $last['failures'];

$batches = [];
$rows = [];
if ($ids) {
    $in = implode(',', array_fill(0, count($ids), '?'));
    $q = $pdo->prepare("SELECT b.*, nt.theme_name FROM import_batches b
                        LEFT JOIN national_themes nt ON nt.national_theme_id = b.national_theme_id
                        WHERE b.import_batch_id IN ($in) ORDER BY b.import_batch_id");
    $q->execute($ids);
    $batches = $q->fetchAll();

    $q = $pdo->prepare("SELECT s.*, b.file_name FROM import_staging_rows s
                        JOIN import_batches b ON b.import_batch_id = s.import_batch_id
                        WHERE s.import_batch_id IN ($in) ORDER BY s.import_batch_id, s.source_row");
    $q->execute($ids);
    $rows = $q->fetchAll();
}
$themes = $pdo->query('SELECT national_theme_id, theme_name FROM national_themes ORDER BY theme_name')->fetchAll();

$totals = ['Ready' => 0, 'Warning' => 0, 'Duplicate' => 0, 'Error' => 0];
foreach ($rows as $r) {
    if (isset($totals[$r['validation_status']])) $totals[$r['validation_status']]++;
}
$badge = [
    'Ready' => 'bg-success',
    'Warning' => 'bg-warning text-dark',
    'Duplicate' => 'bg-secondary',
    'Error' => 'bg-danger',
];
$statusBadge = ['Staged' => 'bg-info text-dark', 'Committed' => 'bg-success', 'Rolled Back' => 'bg-secondary', 'Discarded' => 'bg-secondary'];

require __DIR__ . '/../includes/header.php';
require __DIR__ . '/../includes/nav.php';
require __DIR__ . '/../includes/dev_banner.php';
?>
<main id="main-content" class="container py-5">
    <h1>Import Validation Report</h1>
    <p class="text-muted mb-4">Only <strong>Ready</strong> and <strong>Warning</strong> rows are committed.
        Duplicate and Error rows are skipped. Fix those in the source file and upload again.</p>
    <?php require __DIR__ . '/../includes/flash.php'; ?>

    <?php foreach ($failures as $f): ?>
        <div class="alert alert-danger" role="alert"><strong><?= e($f['name']) ?>:</strong> <?= e($f['reason']) ?></div>
    <?php endforeach; ?>

    <?php if (!$batches): ?>
        <div class="alert alert-info">No staged rows to show. <a href="import.php">Upload files</a>.</div>
    <?php else: ?>

    <div class="row g-3 mb-4" aria-label="Row counts by status">
        <?php foreach ($totals as $status => $count): ?>
            <div class="col-6 col-md-3">
                <button type="button" class="card w-100 text-start status-filter" data-status="<?= e($status) ?>" aria-pressed="false">
                    <span class="card-body d-block">
                        <span class="badge <?= $badge[$status] ?>"><?= e($status) ?></span>
                        <span class="d-block fs-3 fw-bold"><?= (int)$count ?></span>
                    </span>
                </button>
            </div>
        <?php endforeach; ?>
    </div>

    <h2 class="h4">Batches</h2>
    <div class="row g-3 mb-4">
        <?php foreach ($batches as $b): ?>
            <div class="col-lg-6">
                <section class="card h-100">
                    <div class="card-body">
                        <h3 class="h6 mb-1">Batch #<?= (int)$b['import_batch_id'] ?> — <?= e($b['file_name']) ?>
                            <span class="badge <?= $statusBadge[$b['status']] ?? 'bg-light text-dark' ?>"><?= e($b['status']) ?></span></h3>
                        <p class="small text-muted mb-2">
                            Contributor: <?= e($b['contributing_student'] ?? 'Unknown (file not named LastName_FirstName)') ?> ·
                            <?= (int)$b['total_rows'] ?> rows:
                            <?= (int)$b['ready_rows'] ?> ready, <?= (int)$b['warning_rows'] ?> warning,
                            <?= (int)$b['duplicate_rows'] ?> duplicate, <?= (int)$b['error_rows'] ?> error
                            <?php if ($b['theme_name']): ?> · Theme: <?= e($b['theme_name']) ?><?php endif; ?>
                        </p>
                        <?php if ($b['status'] === 'Staged'): ?>
                            <form method="post" action="import_history.php" class="row g-2 align-items-end">
                                <?= csrf_field() ?>
                                <input type="hidden" name="batch_id" value="<?= (int)$b['import_batch_id'] ?>">
                                <input type="hidden" name="return" value="validation">
                                <div class="col-sm-8">
                                    <label class="form-label small" for="theme-<?= (int)$b['import_batch_id'] ?>">National theme for this student's national rows</label>
                                    <select class="form-select form-select-sm" id="theme-<?= (int)$b['import_batch_id'] ?>" name="national_theme_id">
                                        <option value="">— None / set later —</option>
                                        <?php foreach ($themes as $t): ?>
                                            <option value="<?= (int)$t['national_theme_id'] ?>"><?= e($t['theme_name']) ?></option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                                <div class="col-sm-4 d-flex gap-2">
                                    <button class="btn btn-primary btn-sm" name="action" value="commit"
                                            data-confirm="Commit <?= (int)$b['ready_rows'] + (int)$b['warning_rows'] ?> row(s) from <?= e($b['file_name']) ?> to the live list?">Commit</button>
                                    <button class="btn btn-outline-secondary btn-sm" name="action" value="discard"
                                            data-confirm="Discard this staged batch? Nothing will be imported.">Discard</button>
                                </div>
                            </form>
                        <?php endif; ?>
                    </div>
                </section>
            </div>
        <?php endforeach; ?>
    </div>

    <div class="d-flex justify-content-between align-items-center mb-2">
        <h2 class="h4 mb-0">Rows</h2>
        <button type="button" class="btn btn-link btn-sm" id="show-all">Show all statuses</button>
    </div>
    <div class="table-responsive">
        <table class="table table-striped align-middle" id="rows-table">
            <thead><tr><th scope="col">File</th><th scope="col">Row</th><th scope="col">Scholarship</th><th scope="col">Status</th><th scope="col">Reasons</th></tr></thead>
            <tbody>
            <?php foreach ($rows as $r): $data = json_decode($r['raw_data'], true); ?>
                <tr data-status="<?= e($r['validation_status']) ?>">
                    <td><?= e($r['file_name']) ?></td>
                    <td><?= (int)$r['source_row'] ?></td>
                    <td><?= e($data['clean']['scholarship_name'] ?? '') ?></td>
                    <td><span class="badge <?= $badge[$r['validation_status']] ?? 'bg-light text-dark' ?>"><?= e($r['validation_status']) ?></span></td>
                    <td class="small"><?= e($r['error_message']) ?></td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
    <?php endif; ?>

    <div class="mt-4 d-flex gap-2">
        <a class="btn btn-outline-secondary" href="import_history.php">Import history</a>
        <a class="btn btn-outline-primary" href="import.php">Upload more files</a>
    </div>
</main>
<?php
$pageScript = <<<'JS'
// Click a status card to show only those rows.
$('.status-filter').on('click', function () {
    const status = $(this).data('status');
    $('.status-filter').attr('aria-pressed', 'false').removeClass('border-primary');
    $(this).attr('aria-pressed', 'true').addClass('border-primary');
    $('#rows-table tbody tr').each(function () { $(this).toggle($(this).data('status') === status); });
});
$('#show-all').on('click', function () {
    $('.status-filter').attr('aria-pressed', 'false').removeClass('border-primary');
    $('#rows-table tbody tr').show();
});
JS;
require __DIR__ . '/../includes/footer.php';
