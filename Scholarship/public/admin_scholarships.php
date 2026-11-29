<?php
/**
 * Admin scholarship list (FR-ADM-05): filter by state, contributing student,
 * import batch, national theme and status; DataTables sort/search; bulk actions.
 */
require_once __DIR__ . '/../includes/app.php';
require_role(['Administrator', 'Super-admin']);
require_once __DIR__ . '/../includes/scholarship_form.php';

$pageTitle = 'Manage Scholarships';

// ---- Bulk actions (POST) ---------------------------------------------------
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        if (!verify_csrf($_POST['csrf_token'] ?? null)) {
            throw new InvalidArgumentException('Your session expired. Reload the page and try again.');
        }
        $action = (string)($_POST['bulk_action'] ?? '');
        $ids = is_array($_POST['ids'] ?? null) ? $_POST['ids'] : [];
        $count = scholarship_bulk_action($pdo, $action, $ids, positive_int($_POST['bulk_theme_id'] ?? null));
        $labels = ['archive' => 'archived', 'restore' => 'restored', 'verify' => 'marked verified today', 'set_theme' => 'given the national theme'];
        $msg = "$count scholarship(s) " . ($labels[$action] ?? 'updated') . '.';
        if ($action === 'set_theme' && $count < count($ids)) {
            $msg .= ' State/local scholarships were skipped (themes only apply to national ones).';
        }
        flash('success', $msg);
    } catch (Throwable $e) {
        flash('danger', user_error_message($e));
    }
    header('Location: admin_scholarships.php' . (empty($_POST['return_query']) ? '' : '?' . $_POST['return_query']));
    exit;
}

// ---- Filters (GET) ---------------------------------------------------------
$f = [
    'state' => positive_int($_GET['state'] ?? null),
    'batch' => positive_int($_GET['batch'] ?? null),
    'provider' => positive_int($_GET['provider'] ?? null),
    'theme' => $_GET['theme'] ?? '',            // '' any, 'none', or an ID
    'student' => trim((string)($_GET['student'] ?? '')),
    'status' => in_array($_GET['status'] ?? 'Active', ['Active', 'Archived', 'All'], true) ? ($_GET['status'] ?? 'Active') : 'Active',
    'quality' => in_array($_GET['quality'] ?? '', ['stale', 'expired', 'no_fields'], true) ? $_GET['quality'] : '',
];

$where = [];
$params = [];
if ($f['status'] !== 'All') { $where[] = 's.status = ?'; $params[] = $f['status']; }
if ($f['state']) { $where[] = 's.state_id = ?'; $params[] = $f['state']; }
if ($f['batch']) { $where[] = 's.import_batch_id = ?'; $params[] = $f['batch']; }
if ($f['provider']) { $where[] = 's.provider_id = ?'; $params[] = $f['provider']; }
if ($f['student'] !== '') {
    if ($f['student'] === '(none)') { $where[] = 's.contributing_student IS NULL'; }
    else { $where[] = 's.contributing_student = ?'; $params[] = $f['student']; }
}
if ($f['theme'] === 'none') {
    $where[] = "s.national_vs_local = 'National' AND s.national_theme_id IS NULL";
} elseif (positive_int($f['theme'])) {
    $where[] = 's.national_theme_id = ?'; $params[] = (int)$f['theme'];
}
switch ($f['quality']) {
    case 'stale': $where[] = 's.verification_date < (CURDATE() - INTERVAL 6 MONTH)'; break;
    case 'expired': $where[] = 's.rolling_deadline = 0 AND s.application_deadline < CURDATE()'; break;
    case 'no_fields': $where[] = 'NOT EXISTS (SELECT 1 FROM scholarship_fields sf WHERE sf.scholarship_id = s.scholarship_id)'; break;
}

$sql = 'SELECT s.scholarship_id, s.scholarship_name, s.status, s.application_deadline, s.rolling_deadline,
               s.verification_date, s.contributing_student, s.import_batch_id, s.national_vs_local,
               s.award_min, s.award_max, p.provider_name, st.state_code, nt.theme_name,
               (SELECT COUNT(*) FROM scholarship_fields sf WHERE sf.scholarship_id = s.scholarship_id) AS field_count
        FROM scholarships s
        JOIN providers p ON p.provider_id = s.provider_id
        JOIN states st ON st.state_id = s.state_id
        LEFT JOIN national_themes nt ON nt.national_theme_id = s.national_theme_id'
     . ($where ? ' WHERE ' . implode(' AND ', $where) : '')
     . ' ORDER BY s.scholarship_name LIMIT 5000';
$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$scholarships = $stmt->fetchAll();

// Filter dropdown data
$states = $pdo->query("SELECT state_id, state_code, state_name FROM states ORDER BY state_code = 'National' DESC, state_name")->fetchAll();
$themes = $pdo->query('SELECT national_theme_id, theme_name FROM national_themes ORDER BY theme_name')->fetchAll();
$students = $pdo->query('SELECT DISTINCT contributing_student FROM scholarships WHERE contributing_student IS NOT NULL ORDER BY contributing_student')->fetchAll(PDO::FETCH_COLUMN);
$batchList = $pdo->query("SELECT import_batch_id, file_name FROM import_batches WHERE status = 'Committed' ORDER BY import_batch_id DESC")->fetchAll();

$returnQuery = http_build_query(array_filter($_GET, static fn($v) => $v !== '' && $v !== null));

$exportQuery = $_GET;
if (!isset($exportQuery['status'])) {
    $exportQuery['status'] = 'Active';
}
$exportQuery = http_build_query(array_filter($exportQuery, static fn($v) => $v !== '' && $v !== null));

$useDataTables = true;

require __DIR__ . '/../includes/header.php';
require __DIR__ . '/../includes/nav.php';
require __DIR__ . '/../includes/dev_banner.php';
?>
<main id="main-content" class="container-fluid px-lg-5 py-5 manage-scholarships">
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
        <h1 class="mb-0">Manage Scholarships</h1>
        <div class="d-flex flex-wrap gap-2">
            <a class="btn btn-success" href="export_scholarships.php?<?= e($exportQuery) ?>">Export filtered CSV</a>
            <a class="btn btn-outline-success" href="export_scholarships.php?status=All">Export all CSV</a>
            <a class="btn btn-success" href="export_scholarships.php?status=All&amp;format=xlsx">Export all Excel</a>
            <a class="btn btn-primary" href="scholarship_edit.php">+ Add scholarship</a>
        </div>
    </div>
    <?php require __DIR__ . '/../includes/flash.php'; ?>

    <form method="get" class="search-panel mb-4" aria-label="Filter scholarships">
        <div class="row g-3 align-items-end">
            <div class="col-6 col-md-4 col-xl">
                <label class="form-label" for="f-state">State</label>
                <select class="form-select" id="f-state" name="state">
                    <option value="">Any</option>
                    <?php foreach ($states as $s): ?>
                        <option value="<?= (int)$s['state_id'] ?>" <?= $f['state'] === (int)$s['state_id'] ? 'selected' : '' ?>><?= e($s['state_name']) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-6 col-md-4 col-xl">
                <label class="form-label" for="f-student">Contributing student</label>
                <select class="form-select" id="f-student" name="student">
                    <option value="">Any</option>
                    <option value="(none)" <?= $f['student'] === '(none)' ? 'selected' : '' ?>>(none recorded)</option>
                    <?php foreach ($students as $name): ?>
                        <option value="<?= e($name) ?>" <?= $f['student'] === $name ? 'selected' : '' ?>><?= e($name) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-6 col-md-4 col-xl">
                <label class="form-label" for="f-batch">Import batch</label>
                <select class="form-select" id="f-batch" name="batch">
                    <option value="">Any</option>
                    <?php foreach ($batchList as $b): ?>
                        <option value="<?= (int)$b['import_batch_id'] ?>" <?= $f['batch'] === (int)$b['import_batch_id'] ? 'selected' : '' ?>>#<?= (int)$b['import_batch_id'] ?> <?= e($b['file_name']) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-6 col-md-4 col-xl">
                <label class="form-label" for="f-theme">National theme</label>
                <select class="form-select" id="f-theme" name="theme">
                    <option value="">Any</option>
                    <option value="none" <?= $f['theme'] === 'none' ? 'selected' : '' ?>>National, no theme yet</option>
                    <?php foreach ($themes as $t): ?>
                        <option value="<?= (int)$t['national_theme_id'] ?>" <?= (string)$f['theme'] === (string)$t['national_theme_id'] ? 'selected' : '' ?>><?= e($t['theme_name']) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-6 col-md-4 col-xl">
                <label class="form-label" for="f-status">Status</label>
                <select class="form-select" id="f-status" name="status">
                    <?php foreach (['Active', 'Archived', 'All'] as $st): ?>
                        <option <?= $f['status'] === $st ? 'selected' : '' ?>><?= $st ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-6 col-md-4 col-xl">
                <label class="form-label" for="f-quality">Needs attention</label>
                <select class="form-select" id="f-quality" name="quality">
                    <option value="">—</option>
                    <option value="stale" <?= $f['quality'] === 'stale' ? 'selected' : '' ?>>Verified &gt; 6 months ago</option>
                    <option value="expired" <?= $f['quality'] === 'expired' ? 'selected' : '' ?>>Deadline passed</option>
                    <option value="no_fields" <?= $f['quality'] === 'no_fields' ? 'selected' : '' ?>>No field of study</option>
                </select>
            </div>
            <div class="col-12 col-xl-auto d-flex gap-2">
                <button class="btn btn-primary w-100" type="submit">Filter</button>
            </div>
        </div>
        <?php if ($f['provider']): ?><input type="hidden" name="provider" value="<?= (int)$f['provider'] ?>"><?php endif; ?>
        <div class="mt-2">
            <?php if ($f['provider']): ?><span class="badge bg-info text-dark me-2">Provider #<?= (int)$f['provider'] ?> only</span><?php endif; ?>
            <a href="admin_scholarships.php">Clear filters</a>
        </div>
    </form>

    <form method="post" id="bulk-form">
        <?= csrf_field() ?>
        <input type="hidden" name="return_query" value="<?= e($returnQuery) ?>">
        <div class="d-flex flex-wrap align-items-end gap-2 mb-3" role="group" aria-label="Bulk actions">
            <div>
                <label class="form-label small mb-1" for="bulk_action">With selected (<span id="selected-count">0</span>)</label>
                <select class="form-select" id="bulk_action" name="bulk_action">
                    <option value="">Choose action…</option>
                    <option value="verify">Mark verified today</option>
                    <option value="archive">Archive</option>
                    <option value="restore">Restore (un-archive)</option>
                    <option value="set_theme">Set national theme…</option>
                </select>
            </div>
            <div id="bulk-theme-wrap" class="d-none">
                <label class="form-label small mb-1" for="bulk_theme_id">Theme</label>
                <select class="form-select" id="bulk_theme_id" name="bulk_theme_id">
                    <option value="">Choose theme…</option>
                    <?php foreach ($themes as $t): ?>
                        <option value="<?= (int)$t['national_theme_id'] ?>"><?= e($t['theme_name']) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <button class="btn btn-outline-primary" type="submit">Apply</button>
            <span class="text-muted small ms-auto"><?= count($scholarships) ?> scholarship(s) match the filters</span>
        </div>

        <div class="table-responsive">
            <table class="table table-striped table-hover align-middle w-100" id="scholarships-table">
                <thead>
                <tr>
                    <th scope="col"><input class="form-check-input" type="checkbox" id="select-all" aria-label="Select all visible"></th>
                    <th scope="col">ID</th>
                    <th scope="col">Scholarship</th>
                    <th scope="col">Provider</th>
                    <th scope="col">State</th>
                    <th scope="col">Award</th>
                    <th scope="col">Deadline</th>
                    <th scope="col">Verified</th>
                    <th scope="col">Theme</th>
                    <th scope="col">Student</th>
                    <th scope="col">Batch</th>
                    <th scope="col">Status</th>
                </tr>
                </thead>
                <tbody>
                <?php foreach ($scholarships as $s):
                    $id = (int)$s['scholarship_id'];
                    $expired = !$s['rolling_deadline'] && $s['application_deadline'] && $s['application_deadline'] < date('Y-m-d');
                    $stale = is_stale($s['verification_date']);
                ?>
                    <tr>
                        <td><input class="form-check-input row-check" type="checkbox" name="ids[]" value="<?= $id ?>" aria-label="Select <?= e($s['scholarship_name']) ?>"></td>
                        <td><?= $id ?></td>
                        <td>
                            <a href="scholarship_edit.php?id=<?= $id ?>"><?= e($s['scholarship_name']) ?></a>
                            <?php if (!$s['field_count']): ?><span class="badge bg-warning text-dark ms-1" title="No field of study — invisible to field searches">no field</span><?php endif; ?>
                        </td>
                        <td class="small"><?= e($s['provider_name']) ?></td>
                        <td><?= e($s['state_code']) ?></td>
                        <td class="small" data-order="<?= e($s['award_max'] ?? 0) ?>"><?= e(money_value($s['award_min'], $s['award_max'])) ?></td>
                        <td data-order="<?= e($s['rolling_deadline'] ? '9999-12-31' : ($s['application_deadline'] ?? '9999-12-30')) ?>" class="text-nowrap <?= $expired ? 'text-danger' : '' ?>">
                            <?= e(deadline_value($s['application_deadline'], $s['rolling_deadline'])) ?><?= $expired ? ' <span class="visually-hidden">(passed)</span>' : '' ?>
                        </td>
                        <td data-order="<?= e($s['verification_date']) ?>" class="text-nowrap <?= $stale ? 'text-danger fw-semibold' : '' ?>">
                            <?= e($s['verification_date']) ?><?= $stale ? ' <span class="badge bg-danger">stale</span>' : '' ?>
                        </td>
                        <td class="small"><?= e($s['theme_name'] ?? ($s['national_vs_local'] === 'National' ? '— not set' : '')) ?></td>
                        <td class="small"><?= e($s['contributing_student'] ?? '') ?></td>
                        <td><?= $s['import_batch_id'] ? '<a href="import_validation.php?batch=' . (int)$s['import_batch_id'] . '">#' . (int)$s['import_batch_id'] . '</a>' : '—' ?></td>
                        <td><span class="badge <?= $s['status'] === 'Active' ? 'bg-success' : 'bg-secondary' ?>"><?= e($s['status']) ?></span></td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </form>
</main>
<?php
$pageScript = <<<'JS'
const table = new DataTable('#scholarships-table', {
    pageLength: 25,
    order: [[2, 'asc']],
    columnDefs: [{ targets: 0, orderable: false, searchable: false }],
    language: { search: 'Search within results:' }
});

function updateCount() { $('#selected-count').text($('.row-check:checked').length); }

// Select-all applies to every row matching the current DataTables search, on all pages.
$('#select-all').on('change', function () {
    const checked = this.checked;
    table.rows({ search: 'applied' }).nodes().to$().find('.row-check').prop('checked', checked);
    updateCount();
});
$(document).on('change', '.row-check', updateCount);

$('#bulk_action').on('change', function () {
    $('#bulk-theme-wrap').toggleClass('d-none', this.value !== 'set_theme');
});

$('#bulk-form').on('submit', function (event) {
    // Rows on other DataTables pages are not in the DOM; copy their checked IDs into the form.
    $(this).find('input.carry').remove();
    const form = this;
    table.rows().nodes().to$().find('.row-check:checked').each(function () {
        if (!$.contains(form, this)) {
            $('<input type="hidden" class="carry" name="ids[]">').val(this.value).appendTo(form);
        }
    });
    const n = table.rows().nodes().to$().find('.row-check:checked').length;
    const action = $('#bulk_action').val();
    if (!action) { event.preventDefault(); alert('Choose a bulk action.'); return; }
    if (n === 0) { event.preventDefault(); alert('Select at least one scholarship.'); return; }
    if (action === 'set_theme' && !$('#bulk_theme_id').val()) { event.preventDefault(); alert('Choose a theme.'); return; }
    const words = { verify: 'Mark ' + n + ' scholarship(s) as verified today?', archive: 'Archive ' + n + ' scholarship(s)? They will be hidden from families.',
                    restore: 'Restore ' + n + ' scholarship(s)?', set_theme: 'Set the theme on ' + n + ' scholarship(s)?' };
    if (!confirm(words[action])) event.preventDefault();
});
JS;
require __DIR__ . '/../includes/footer.php';
