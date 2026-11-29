<?php
/**
 * Provider management (FR-ADM-04): create, edit name/type, delete unused,
 * merge two spellings of the same provider, and a "likely duplicates" list.
 */
require_once __DIR__ . '/../includes/app.php';
require_role(['Administrator', 'Super-admin']);

$pageTitle = 'Manage Providers';

/** Validate a provider name + type from POST. */
function provider_input(PDO $pdo, array $in): array
{
    $name = trim(preg_replace('/\s+/u', ' ', str_replace("\xC2\xA0", ' ', (string)($in['provider_name'] ?? ''))));
    $type = positive_int($in['provider_type_id'] ?? null);
    if ($name === '' || mb_strlen($name) > 255) {
        throw new InvalidArgumentException('Provider name must be 1–255 characters.');
    }
    $q = $pdo->prepare('SELECT 1 FROM provider_types WHERE provider_type_id = ?');
    $q->execute([$type ?? 0]);
    if (!$q->fetchColumn()) {
        throw new InvalidArgumentException('Choose a provider type.');
    }
    return [$name, $type];
}

function provider_exists_message(): string
{
    return 'A provider with that name and type already exists. Use Merge instead.';
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = (string)($_POST['action'] ?? '');
    try {
        if (!verify_csrf($_POST['csrf_token'] ?? null)) {
            throw new InvalidArgumentException('Your session expired. Reload the page and try again.');
        }
        $pdo->beginTransaction();
        switch ($action) {
            case 'create':
                [$name, $type] = provider_input($pdo, $_POST);
                try {
                    $pdo->prepare('INSERT INTO providers (provider_name, provider_type_id) VALUES (?, ?)')->execute([$name, $type]);
                } catch (PDOException $e) {
                    if ($e->getCode() === '23000') throw new InvalidArgumentException(provider_exists_message());
                    throw $e;
                }
                $newId = (int)$pdo->lastInsertId();
                admin_log($pdo, 'create', 'providers', $newId, 'Created provider: ' . $name);
                flash('success', 'Provider created.');
                break;

            case 'edit':
                $id = positive_int($_POST['provider_id'] ?? null);
                [$name, $type] = provider_input($pdo, $_POST);
                $q = $pdo->prepare('SELECT provider_name, provider_type_id FROM providers WHERE provider_id = ? FOR UPDATE');
                $q->execute([$id ?? 0]);
                $old = $q->fetch();
                if (!$old) throw new InvalidArgumentException('Provider no longer exists.');
                try {
                    $pdo->prepare('UPDATE providers SET provider_name = ?, provider_type_id = ? WHERE provider_id = ?')->execute([$name, $type, $id]);
                } catch (PDOException $e) {
                    if ($e->getCode() === '23000') throw new InvalidArgumentException(provider_exists_message());
                    throw $e;
                }
                admin_log($pdo, 'edit', 'providers', $id, ['changed' => [
                    'provider_name' => ['old' => $old['provider_name'], 'new' => $name],
                    'provider_type_id' => ['old' => (int)$old['provider_type_id'], 'new' => $type],
                ]]);
                flash('success', 'Provider updated.');
                break;

            case 'delete':
                $id = positive_int($_POST['provider_id'] ?? null);
                $q = $pdo->prepare('SELECT provider_name FROM providers WHERE provider_id = ? FOR UPDATE');
                $q->execute([$id ?? 0]);
                $name = $q->fetchColumn();
                if ($name === false) throw new InvalidArgumentException('Provider no longer exists.');
                $q = $pdo->prepare('SELECT COUNT(*) FROM scholarships WHERE provider_id = ?');
                $q->execute([$id]);
                if ((int)$q->fetchColumn() > 0) {
                    throw new InvalidArgumentException('This provider still has scholarships (including archived). Merge it into another provider instead.');
                }
                $pdo->prepare('DELETE FROM providers WHERE provider_id = ?')->execute([$id]);
                admin_log($pdo, 'delete', 'providers', $id, 'Deleted unused provider: ' . $name);
                flash('success', 'Provider deleted.');
                break;

            case 'merge':
                $source = positive_int($_POST['source_provider_id'] ?? null);
                $target = positive_int($_POST['target_provider_id'] ?? null);
                if (!$source || !$target || $source === $target) {
                    throw new InvalidArgumentException('Select two different providers.');
                }
                $q = $pdo->prepare('SELECT provider_id, provider_name FROM providers WHERE provider_id IN (?, ?) FOR UPDATE');
                $q->execute([$source, $target]);
                $names = array_column($q->fetchAll(), 'provider_name', 'provider_id');
                if (count($names) !== 2) throw new InvalidArgumentException('One or both providers no longer exist.');
                $q = $pdo->prepare('UPDATE scholarships SET provider_id = ?, updated_by_user_id = ? WHERE provider_id = ?');
                $q->execute([$target, acting_user_id(), $source]);
                $changed = $q->rowCount();
                $pdo->prepare('DELETE FROM providers WHERE provider_id = ?')->execute([$source]);
                admin_log($pdo, 'merge', 'providers', $target,
                    "Merged provider #$source ({$names[$source]}) into #$target ({$names[$target]}); reassigned $changed scholarship(s)");
                flash('success', "Merged “{$names[$source]}” into “{$names[$target]}”; $changed scholarship(s) reassigned.");
                break;

            default:
                throw new InvalidArgumentException('Unknown action.');
        }
        $pdo->commit();
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) $pdo->rollBack();
        flash('danger', user_error_message($e));
    }
    header('Location: admin_providers.php');
    exit;
}

$providers = $pdo->query('SELECT p.provider_id, p.provider_name, p.provider_type_id, pt.provider_type_name,
        (SELECT COUNT(*) FROM scholarships s WHERE s.provider_id = p.provider_id) AS scholarship_count
    FROM providers p JOIN provider_types pt ON pt.provider_type_id = p.provider_type_id
    ORDER BY p.provider_name, p.provider_id')->fetchAll();
$types = $pdo->query('SELECT provider_type_id, provider_type_name FROM provider_types ORDER BY provider_type_name')->fetchAll();

/*
 * Likely duplicates: names that are equal after removing punctuation, common
 * suffixes ("Foundation", "Inc") and a leading "The", or where one name is an
 * acronym of the other / starts with the other.
 */
function provider_key(string $name): string
{
    $n = strtolower($name);
    $n = preg_replace('/\(.*?\)/', ' ', $n);
    $n = preg_replace('/[^a-z0-9 ]+/', ' ', $n);
    $n = preg_replace('/\b(the|inc|incorporated|llc|foundation|fund|trust|corp|corporation|co|company|org|organization)\b/', ' ', $n);
    return trim(preg_replace('/\s+/', ' ', $n));
}
function provider_acronym(string $name): string
{
    // "National Society of High School Scholars" -> "nshss" (small words skipped)
    $name = preg_replace('/\(.*?\)/', ' ', $name);
    $name = preg_replace('/\b(of|and|the|for|in|on|at|to|a|an)\b/i', ' ', $name);
    preg_match_all('/\b[A-Za-z]/', $name, $m);
    return strtolower(implode('', $m[0]));
}
function first_words(string $key, int $n): string
{
    return implode(' ', array_slice(explode(' ', $key), 0, $n));
}
$pairs = [];
$count = count($providers);
for ($i = 0; $i < $count; $i++) {
    for ($j = $i + 1; $j < $count; $j++) {
        $a = $providers[$i]; $b = $providers[$j];
        $ka = provider_key($a['provider_name']); $kb = provider_key($b['provider_name']);
        $firstWordA = strtok($ka, ' ');
        $firstWordB = strtok($kb, ' ');
        $reason = null;
        if ($ka !== '' && $ka === $kb) {
            $reason = 'Same name apart from punctuation/suffix';
        } elseif (strlen($ka) >= 6 && strlen($kb) >= 6 && (str_starts_with($ka, $kb) || str_starts_with($kb, $ka))) {
            $reason = 'One name starts with the other';
        } elseif ($firstWordA !== false && ($firstWordA === provider_acronym($b['provider_name']) || $firstWordB === provider_acronym($a['provider_name'])) && strlen((string)$firstWordA) >= 3) {
            $reason = 'Acronym match';
        } elseif (substr_count($ka, ' ') >= 3 && first_words($ka, 4) === first_words($kb, 4)) {
            $reason = 'Same first four words';
        } elseif (strlen($ka) >= 8 && levenshtein(substr($ka, 0, 60), substr($kb, 0, 60)) <= 2) {
            $reason = 'Spelling differs by 1–2 letters';
        }
        if ($reason) $pairs[] = [$a, $b, $reason];
    }
}

$useDataTables = true;
require __DIR__ . '/../includes/header.php';
require __DIR__ . '/../includes/nav.php';
require __DIR__ . '/../includes/dev_banner.php';
?>
<main id="main-content" class="container py-5 provider-management">
    <h1 class="mb-3">Provider Management</h1>
    <?php require __DIR__ . '/../includes/flash.php'; ?>

    <div class="row g-4">
        <section class="col-lg-5">
            <div class="card h-100"><div class="card-body">
                <h2 class="h5">Add provider</h2>
                <form method="post" id="create-provider-form" novalidate>
                    <?= csrf_field() ?><input type="hidden" name="action" value="create">
                    <label class="form-label" for="provider_name">Provider name</label>
                    <input class="form-control mb-1" id="provider_name" name="provider_name" maxlength="255" required>
                    <div class="invalid-feedback mb-2">Enter a provider name.</div>
                    <label class="form-label mt-2" for="provider_type_id">Provider type</label>
                    <select class="form-select mb-1" id="provider_type_id" name="provider_type_id" required>
                        <option value="">Choose type</option>
                        <?php foreach ($types as $t): ?><option value="<?= (int)$t['provider_type_id'] ?>"><?= e($t['provider_type_name']) ?></option><?php endforeach; ?>
                    </select>
                    <div class="invalid-feedback mb-2">Choose a provider type.</div>
                    <button class="btn btn-primary mt-2">Create provider</button>
                </form>
            </div></div>
        </section>
        <section class="col-lg-7">
            <div class="card h-100"><div class="card-body">
                <h2 class="h5">Merge providers</h2>
                <p class="small text-muted">All scholarships of the source move to the destination, then the source is deleted. Logged in the audit log; not automatically reversible.</p>
                <form method="post" id="merge-provider-form">
                    <?= csrf_field() ?><input type="hidden" name="action" value="merge">
                    <label class="form-label" for="source_provider_id">Source provider (will be deleted)</label>
                    <select class="form-select mb-3" id="source_provider_id" name="source_provider_id" required>
                        <option value="">Choose source</option>
                        <?php foreach ($providers as $p): ?><option value="<?= (int)$p['provider_id'] ?>"><?= e($p['provider_name']) ?> — <?= e($p['provider_type_name']) ?> (<?= (int)$p['scholarship_count'] ?>)</option><?php endforeach; ?>
                    </select>
                    <label class="form-label" for="target_provider_id">Destination provider (will remain)</label>
                    <select class="form-select mb-3" id="target_provider_id" name="target_provider_id" required>
                        <option value="">Choose destination</option>
                        <?php foreach ($providers as $p): ?><option value="<?= (int)$p['provider_id'] ?>"><?= e($p['provider_name']) ?> — <?= e($p['provider_type_name']) ?> (<?= (int)$p['scholarship_count'] ?>)</option><?php endforeach; ?>
                    </select>
                    <button class="btn btn-danger">Merge providers</button>
                </form>
            </div></div>
        </section>
    </div>

    <section class="mt-5">
        <h2 class="h4">Likely duplicates <span class="badge bg-secondary"><?= count($pairs) ?></span></h2>
        <?php if (!$pairs): ?>
            <p class="text-muted">No likely duplicate spellings found.</p>
        <?php else: ?>
            <p class="small text-muted">Suggestions only. Check each pair before merging. "Use" fills the merge form above.</p>
            <div class="table-responsive"><table class="table table-sm align-middle">
                <thead><tr><th scope="col">Provider A</th><th scope="col">Provider B</th><th scope="col">Why</th><th scope="col">Merge</th></tr></thead>
                <tbody>
                <?php foreach ($pairs as [$a, $b, $why]):
                    // Suggest keeping the one with more scholarships.
                    [$keep, $drop] = $a['scholarship_count'] >= $b['scholarship_count'] ? [$a, $b] : [$b, $a]; ?>
                    <tr>
                        <td><?= e($a['provider_name']) ?> <span class="text-muted small">(<?= (int)$a['scholarship_count'] ?>)</span></td>
                        <td><?= e($b['provider_name']) ?> <span class="text-muted small">(<?= (int)$b['scholarship_count'] ?>)</span></td>
                        <td class="small"><?= e($why) ?></td>
                        <td><button type="button" class="btn btn-sm btn-outline-primary use-pair"
                                    data-source="<?= (int)$drop['provider_id'] ?>" data-target="<?= (int)$keep['provider_id'] ?>">Use</button></td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table></div>
        <?php endif; ?>
    </section>

    <section class="mt-5">
        <h2 class="h4">All providers</h2>
        <div class="table-responsive"><table class="table table-striped align-middle" id="providers-table">
            <thead><tr><th scope="col">ID</th><th scope="col">Provider</th><th scope="col">Type</th><th scope="col">Scholarships</th><th scope="col">Actions</th></tr></thead>
            <tbody>
            <?php foreach ($providers as $p): $pid = (int)$p['provider_id']; ?>
                <tr>
                    <td><?= $pid ?></td>
                    <td><?= e($p['provider_name']) ?></td>
                    <td><?= e($p['provider_type_name']) ?></td>
                    <td><a href="admin_scholarships.php?status=All&amp;provider=<?= $pid ?>"><?= (int)$p['scholarship_count'] ?></a></td>
                    <td class="text-nowrap">
                        <button type="button" class="btn btn-sm btn-outline-secondary" data-bs-toggle="modal" data-bs-target="#edit-modal"
                                data-id="<?= $pid ?>" data-name="<?= e($p['provider_name']) ?>" data-type="<?= (int)$p['provider_type_id'] ?>">Edit</button>
                        <?php if ((int)$p['scholarship_count'] === 0): ?>
                            <form method="post" class="d-inline" data-confirm="Delete provider “<?= e($p['provider_name']) ?>”?">
                                <?= csrf_field() ?><input type="hidden" name="action" value="delete"><input type="hidden" name="provider_id" value="<?= $pid ?>">
                                <button class="btn btn-sm btn-outline-danger">Delete</button>
                            </form>
                        <?php endif; ?>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table></div>
    </section>

    <div class="modal fade" id="edit-modal" tabindex="-1" aria-labelledby="edit-modal-title" aria-hidden="true">
        <div class="modal-dialog"><form method="post" class="modal-content" id="edit-provider-form">
            <div class="modal-header"><h2 class="modal-title h5" id="edit-modal-title">Edit provider</h2>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button></div>
            <div class="modal-body">
                <?= csrf_field() ?><input type="hidden" name="action" value="edit"><input type="hidden" name="provider_id" id="edit-id">
                <label class="form-label" for="edit-name">Provider name</label>
                <input class="form-control mb-3" id="edit-name" name="provider_name" maxlength="255" required>
                <label class="form-label" for="edit-type">Provider type</label>
                <select class="form-select" id="edit-type" name="provider_type_id" required>
                    <?php foreach ($types as $t): ?><option value="<?= (int)$t['provider_type_id'] ?>"><?= e($t['provider_type_name']) ?></option><?php endforeach; ?>
                </select>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancel</button>
                <button class="btn btn-primary">Save</button>
            </div>
        </form></div>
    </div>
</main>
<?php
$pageScript = <<<'JS'
new DataTable('#providers-table', { pageLength: 25, order: [[1, 'asc']], columnDefs: [{ targets: -1, orderable: false }] });

$('#create-provider-form').on('submit', function (event) {
    const nameOk = $.trim($('#provider_name').val()).length > 0;
    const typeOk = !!$('#provider_type_id').val();
    $('#provider_name').toggleClass('is-invalid', !nameOk);
    $('#provider_type_id').toggleClass('is-invalid', !typeOk);
    if (!nameOk || !typeOk) event.preventDefault();
});

$('#merge-provider-form').on('submit', function (event) {
    const source = $('#source_provider_id').val(), target = $('#target_provider_id').val();
    if (!source || !target || source === target) { event.preventDefault(); alert('Choose two different providers.'); return; }
    const s = $('#source_provider_id option:selected').text(), t = $('#target_provider_id option:selected').text();
    if (!confirm('Move all scholarships from\n  ' + s + '\nto\n  ' + t + '\nand delete the source provider?')) event.preventDefault();
});

$('.use-pair').on('click', function () {
    $('#source_provider_id').val($(this).data('source'));
    $('#target_provider_id').val($(this).data('target'));
    $('html, body').animate({ scrollTop: $('#merge-provider-form').offset().top - 80 }, 200);
});

$('#edit-modal').on('show.bs.modal', function (event) {
    const b = $(event.relatedTarget);
    $('#edit-id').val(b.data('id'));
    $('#edit-name').val(b.data('name'));
    $('#edit-type').val(b.data('type'));
});
JS;
require __DIR__ . '/../includes/footer.php';
