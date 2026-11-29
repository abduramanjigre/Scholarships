<?php
/**
 * Audit log viewer (FR-SA-05). Filter by action, table, record, user and date.
 * Iteration 7: restrict to Super-admin only.
 */
require_once __DIR__ . '/../includes/super_admin.php';
sa_gate($pdo);

$pageTitle = 'Audit Log';
$perPage = 50;

$f = [
    'action' => trim((string)($_GET['action'] ?? '')),
    'table' => trim((string)($_GET['table'] ?? '')),
    'record' => positive_int($_GET['record'] ?? null),
    'user' => positive_int($_GET['user'] ?? null),
    'from' => (string)($_GET['from'] ?? ''),
    'to' => (string)($_GET['to'] ?? ''),
];
$page = positive_int($_GET['page'] ?? null) ?? 1;

$where = [];
$params = [];
if ($f['action'] !== '') { $where[] = 'a.action = ?'; $params[] = $f['action']; }
if ($f['table'] !== '') { $where[] = 'a.table_name = ?'; $params[] = $f['table']; }
if ($f['record']) { $where[] = 'a.record_id = ?'; $params[] = $f['record']; }
if ($f['user']) { $where[] = 'a.user_id = ?'; $params[] = $f['user']; }
foreach (['from' => '>=', 'to' => '<'] as $key => $op) {
    $dt = DateTime::createFromFormat('!Y-m-d', $f[$key]);
    if ($dt && $dt->format('Y-m-d') === $f[$key]) {
        if ($key === 'to') $dt->modify('+1 day');
        $where[] = "a.created_at $op ?";
        $params[] = $dt->format('Y-m-d');
    } else {
        $f[$key] = '';
    }
}
$whereSql = $where ? 'WHERE ' . implode(' AND ', $where) : '';

$q = $pdo->prepare("SELECT COUNT(*) FROM audit_log a $whereSql");
$q->execute($params);
$total = (int)$q->fetchColumn();
$pages = max(1, (int)ceil($total / $perPage));
$page = min($page, $pages);
$offset = ($page - 1) * $perPage;

$q = $pdo->prepare("SELECT a.*, u.email, CONCAT_WS(' ', u.first_name, u.last_name) AS who
    FROM audit_log a LEFT JOIN users u ON u.user_id = a.user_id
    $whereSql ORDER BY a.audit_id DESC LIMIT $perPage OFFSET $offset");
$q->execute($params);
$entries = $q->fetchAll();

$actions = $pdo->query('SELECT DISTINCT action FROM audit_log ORDER BY action')->fetchAll(PDO::FETCH_COLUMN);
$tables = $pdo->query('SELECT DISTINCT table_name FROM audit_log WHERE table_name IS NOT NULL ORDER BY table_name')->fetchAll(PDO::FETCH_COLUMN);
$users = $pdo->query('SELECT DISTINCT u.user_id, u.email FROM audit_log a JOIN users u ON u.user_id = a.user_id ORDER BY u.email')->fetchAll();

/** Link from an audit row to the record it is about. */
function audit_record_link(array $row): string
{
    $id = (int)$row['record_id'];
    if (!$id) return '—';
    return match ($row['table_name']) {
        'scholarships' => '<a href="scholarship_edit.php?id=' . $id . '">Scholarship #' . $id . '</a>',
        'import_batches' => '<a href="import_validation.php?batch=' . $id . '">Batch #' . $id . '</a>',
        'providers' => 'Provider #' . $id,
        default => e($row['table_name']) . ' #' . $id,
    };
}

/** Render details: plain text, or a readable version of JSON details. */
function audit_details(?string $details): string
{
    $data = json_decode((string)$details, true);
    if (!is_array($data)) return e($details);
    if (isset($data['changed']) && is_array($data['changed'])) {
        $out = [];
        foreach ($data['changed'] as $field => $c) {
            $old = is_array($c['old'] ?? null) ? implode(',', $c['old']) : (string)($c['old'] ?? '∅');
            $new = is_array($c['new'] ?? null) ? implode(',', $c['new']) : (string)($c['new'] ?? '∅');
            $out[] = '<strong>' . e($field) . '</strong>: ' . e(mb_strimwidth($old, 0, 80, '…')) . ' → ' . e(mb_strimwidth($new, 0, 80, '…'));
        }
        return implode('<br>', $out);
    }
    return '<code class="small">' . e(json_encode($data, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE)) . '</code>';
}

$query = static fn(array $extra) => http_build_query(array_filter(array_merge($f, $extra), static fn($v) => $v !== '' && $v !== null));

require __DIR__ . '/../includes/header.php';
require __DIR__ . '/../includes/nav.php';
require __DIR__ . '/../includes/dev_banner.php';
?>
<main id="main-content" class="container-fluid px-lg-5 py-5 audit-log-page">
    <h1 class="mb-3">Audit Log</h1>

    <form method="get" class="search-panel mb-4">
        <div class="row g-3 align-items-end">
            <div class="col-6 col-md-2">
                <label class="form-label" for="a-action">Action</label>
                <select class="form-select" id="a-action" name="action"><option value="">Any</option>
                    <?php foreach ($actions as $a): ?><option <?= $f['action'] === $a ? 'selected' : '' ?>><?= e($a) ?></option><?php endforeach; ?>
                </select>
            </div>
            <div class="col-6 col-md-2">
                <label class="form-label" for="a-table">Table</label>
                <select class="form-select" id="a-table" name="table"><option value="">Any</option>
                    <?php foreach ($tables as $t): ?><option <?= $f['table'] === $t ? 'selected' : '' ?>><?= e($t) ?></option><?php endforeach; ?>
                </select>
            </div>
            <div class="col-6 col-md-2">
                <label class="form-label" for="a-record">Record ID</label>
                <input class="form-control" id="a-record" name="record" inputmode="numeric" value="<?= e($f['record']) ?>">
            </div>
            <div class="col-6 col-md-2">
                <label class="form-label" for="a-user">User</label>
                <select class="form-select" id="a-user" name="user"><option value="">Any</option>
                    <?php foreach ($users as $u): ?><option value="<?= (int)$u['user_id'] ?>" <?= $f['user'] === (int)$u['user_id'] ? 'selected' : '' ?>><?= e($u['email']) ?></option><?php endforeach; ?>
                </select>
            </div>
            <div class="col-6 col-md-1"><label class="form-label" for="a-from">From</label><input class="form-control" type="date" id="a-from" name="from" value="<?= e($f['from']) ?>"></div>
            <div class="col-6 col-md-1"><label class="form-label" for="a-to">To</label><input class="form-control" type="date" id="a-to" name="to" value="<?= e($f['to']) ?>"></div>
            <div class="col-12 col-md-2 d-flex gap-2"><button class="btn btn-primary w-100">Filter</button><a class="btn btn-outline-secondary" href="admin_audit_log.php">Clear</a></div>
        </div>
    </form>

    <p class="text-muted small"><?= $total ?> entr<?= $total === 1 ? 'y' : 'ies' ?></p>
    <div class="table-responsive">
        <table class="table table-striped align-middle audit-log-table">
            <thead><tr><th scope="col">#</th><th scope="col">When</th><th scope="col">User</th><th scope="col">Action</th><th scope="col">Record</th><th scope="col">Details</th></tr></thead>
            <tbody>
            <?php foreach ($entries as $row): ?>
                <tr>
                    <td><?= (int)$row['audit_id'] ?></td>
                    <td class="text-nowrap small"><?= e($row['created_at']) ?></td>
                    <td class="small"><?= e($row['email'] ?? 'system') ?></td>
                    <td><span class="badge bg-light text-dark border"><?= e($row['action']) ?></span></td>
                    <td class="text-nowrap"><?= audit_record_link($row) ?></td>
                    <td class="small"><?= audit_details($row['details']) ?></td>
                </tr>
            <?php endforeach; ?>
            <?php if (!$entries): ?><tr><td colspan="6" class="text-muted">No entries match.</td></tr><?php endif; ?>
            </tbody>
        </table>
    </div>

    <?php if ($pages > 1): ?>
        <nav aria-label="Audit log pages"><ul class="pagination flex-wrap">
            <li class="page-item<?= $page <= 1 ? ' disabled' : '' ?>"><a class="page-link" href="?<?= e($query(['page' => $page - 1])) ?>">Previous</a></li>
            <li class="page-item disabled"><span class="page-link">Page <?= $page ?> of <?= $pages ?></span></li>
            <li class="page-item<?= $page >= $pages ? ' disabled' : '' ?>"><a class="page-link" href="?<?= e($query(['page' => $page + 1])) ?>">Next</a></li>
        </ul></nav>
    <?php endif; ?>
</main>
<?php require __DIR__ . '/../includes/footer.php'; ?>
