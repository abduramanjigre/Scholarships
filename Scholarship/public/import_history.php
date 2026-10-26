<?php
require_once __DIR__ . '/../includes/app.php';
require_role(['Administrator', 'Super-admin']);
require_once __DIR__ . '/../includes/import_pipeline.php';

$pageTitle = 'Import History';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $batchId = positive_int($_POST['batch_id'] ?? null);
    $action = (string)($_POST['action'] ?? '');
    try {
        if (!verify_csrf($_POST['csrf_token'] ?? null)) {
            throw new InvalidArgumentException('Your session expired. Reload the page and try again.');
        }
        if (!$batchId) {
            throw new InvalidArgumentException('Invalid batch.');
        }
        switch ($action) {
            case 'commit':
                $result = import_commit($batchId, positive_int($_POST['national_theme_id'] ?? null));
                $msg = "Batch #$batchId committed: {$result['inserted']} scholarship(s) added.";
                if ($result['skipped_duplicates']) {
                    $msg .= " {$result['skipped_duplicates']} row(s) skipped because the URL was already live.";
                }
                flash('success', $msg);
                break;
            case 'discard':
                import_discard($batchId);
                flash('success', "Batch #$batchId discarded.");
                break;
            case 'rollback':
                $deleted = import_rollback($batchId, !empty($_POST['force']));
                flash('success', "Batch #$batchId rolled back: $deleted scholarship(s) removed.");
                break;
            default:
                throw new InvalidArgumentException('Unknown action.');
        }
    } catch (Throwable $e) {
        flash('danger', 'Batch #' . ($batchId ?? '?') . ': ' . user_error_message($e));
    }
    // Post/Redirect/Get so refreshing never re-submits a commit or rollback.
    $back = ($_POST['return'] ?? '') === 'validation' ? 'import_validation.php?batch=' . (int)$batchId : 'import_history.php';
    header('Location: ' . $back);
    exit;
}

$batches = $pdo->query("SELECT b.*, nt.theme_name,
        (SELECT COUNT(*) FROM scholarships s WHERE s.import_batch_id = b.import_batch_id) AS live_count,
        (SELECT COUNT(*) FROM scholarships s WHERE s.import_batch_id = b.import_batch_id AND s.updated_by_user_id IS NOT NULL) AS edited_count
    FROM import_batches b
    LEFT JOIN national_themes nt ON nt.national_theme_id = b.national_theme_id
    ORDER BY b.import_batch_id DESC LIMIT 500")->fetchAll();

$statusBadge = ['Staged' => 'bg-info text-dark', 'Committed' => 'bg-success', 'Rolled Back' => 'bg-secondary', 'Discarded' => 'bg-secondary'];
$useDataTables = true;

require __DIR__ . '/../includes/header.php';
require __DIR__ . '/../includes/nav.php';
require __DIR__ . '/../includes/dev_banner.php';
?>
<main id="main-content" class="container-fluid px-lg-5 py-5">
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
        <h1 class="mb-0">Import History</h1>
        <a class="btn btn-primary" href="import.php">Upload files</a>
    </div>
    <?php require __DIR__ . '/../includes/flash.php'; ?>

    <div class="table-responsive">
        <table class="table table-striped align-middle" id="history-table">
            <thead>
            <tr>
                <th scope="col">Batch</th><th scope="col">File</th><th scope="col">Contributor</th><th scope="col">Uploaded</th>
                <th scope="col">Rows</th><th scope="col">Ready</th><th scope="col">Warn</th><th scope="col">Dup</th><th scope="col">Error</th>
                <th scope="col">Live</th><th scope="col">Theme</th><th scope="col">Status</th><th scope="col">Actions</th>
            </tr>
            </thead>
            <tbody>
            <?php foreach ($batches as $b): $id = (int)$b['import_batch_id']; ?>
                <tr>
                    <td><?= $id ?></td>
                    <td><a href="import_validation.php?batch=<?= $id ?>"><?= e($b['file_name']) ?></a></td>
                    <td><?= e($b['contributing_student'] ?? '—') ?></td>
                    <td data-order="<?= e($b['import_date']) ?>"><?= e(date('M j, Y g:ia', strtotime($b['import_date']))) ?></td>
                    <td><?= (int)$b['total_rows'] ?></td>
                    <td><?= (int)$b['ready_rows'] ?></td>
                    <td><?= (int)$b['warning_rows'] ?></td>
                    <td><?= (int)$b['duplicate_rows'] ?></td>
                    <td><?= (int)$b['error_rows'] ?></td>
                    <td>
                        <?php if ($b['live_count']): ?>
                            <a href="admin_scholarships.php?batch=<?= $id ?>&amp;status=All"><?= (int)$b['live_count'] ?></a>
                        <?php else: ?>0<?php endif; ?>
                    </td>
                    <td class="small"><?= e($b['theme_name'] ?? '—') ?></td>
                    <td><span class="badge <?= $statusBadge[$b['status']] ?? 'bg-light text-dark' ?>"><?= e($b['status']) ?></span></td>
                    <td>
                        <?php if ($b['status'] === 'Staged'): ?>
                            <a class="btn btn-sm btn-primary" href="import_validation.php?batch=<?= $id ?>">Review &amp; commit</a>
                        <?php elseif ($b['status'] === 'Committed'): ?>
                            <form method="post" class="d-flex flex-column gap-1"
                                  data-confirm="Roll back batch #<?= $id ?>? This deletes the <?= (int)$b['live_count'] ?> scholarship(s) it created.">
                                <?= csrf_field() ?>
                                <input type="hidden" name="batch_id" value="<?= $id ?>">
                                <?php if ($b['edited_count']): ?>
                                    <div class="form-check small">
                                        <input class="form-check-input" type="checkbox" name="force" value="1" id="force-<?= $id ?>">
                                        <label class="form-check-label" for="force-<?= $id ?>">Delete <?= (int)$b['edited_count'] ?> edited record(s) too</label>
                                    </div>
                                <?php endif; ?>
                                <button class="btn btn-sm btn-outline-danger" name="action" value="rollback">Roll back</button>
                            </form>
                        <?php endif; ?>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</main>
<?php
$pageScript = <<<'JS'
new DataTable('#history-table', { order: [[0, 'desc']], pageLength: 25, columnDefs: [{ targets: -1, orderable: false }] });
JS;
require __DIR__ . '/../includes/footer.php';
