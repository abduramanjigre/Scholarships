<?php
/**
 * Create / view / edit / archive / restore / verify one scholarship
 * (FR-ADM-01, FR-ADM-02, FR-ADM-03). ?id=N edits; no id creates.
 */
require_once __DIR__ . '/../includes/app.php';
require_role(['Administrator', 'Super-admin']);
require_once __DIR__ . '/../includes/scholarship_form.php';

$id = positive_int($_GET['id'] ?? null);
$errors = [];
$formError = '';

if ($id) {
    $existing = scholarship_snapshot($pdo, $id);
    if (!$existing) {
        flash('danger', 'Scholarship #' . $id . ' was not found.');
        header('Location: admin_scholarships.php');
        exit;
    }
}

// ---- POST: save, or a single-record action ---------------------------------
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = (string)($_POST['action'] ?? 'save');
    if (!verify_csrf($_POST['csrf_token'] ?? null)) {
        $formError = 'Your session expired. Reload the page and try again. Your changes were not saved.';
    } elseif ($action === 'save') {
        [$data, $relations, $errors] = validate_scholarship($pdo, $_POST, $id);
        if (!$errors) {
            try {
                $savedId = save_scholarship($pdo, $data, $relations, $id);
                flash('success', $id ? 'Changes saved.' : 'Scholarship created.');
                header('Location: scholarship_edit.php?id=' . $savedId);
                exit;
            } catch (Throwable $e) {
                $formError = user_error_message($e);
            }
        } else {
            $formError = 'Please fix the ' . count($errors) . ' highlighted field(s) below.';
        }
    } elseif ($id && in_array($action, ['archive', 'restore', 'verify'], true)) {
        try {
            $n = scholarship_bulk_action($pdo, $action, [$id]);
            $done = ['archive' => 'Scholarship archived. It is hidden from families.', 'restore' => 'Scholarship restored.', 'verify' => 'Marked as verified today.'];
            flash($n ? 'success' : 'info', $n ? $done[$action] : 'Nothing changed.');
        } catch (Throwable $e) {
            flash('danger', user_error_message($e));
        }
        header('Location: scholarship_edit.php?id=' . $id);
        exit;
    } else {
        $formError = 'Unknown action.';
    }
}

// ---- Values to show in the form -------------------------------------------
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? 'save') === 'save') {
    // Re-show what the admin typed after a validation error.
    $values = array_merge($id ? $existing : blank_scholarship(), $_POST);
    $values['rolling_deadline'] = !empty($_POST['rolling_deadline']) ? 1 : 0;
    $selected = [];
    foreach (['grades', 'categories', 'fields'] as $k) {
        $selected[$k] = array_map('intval', is_array($_POST[$k] ?? null) ? $_POST[$k] : []);
    }
} elseif ($id) {
    $values = $existing;
    $selected = ['grades' => $existing['grades'], 'categories' => $existing['categories'], 'fields' => $existing['fields']];
} else {
    $values = blank_scholarship();
    $selected = ['grades' => [], 'categories' => [], 'fields' => []];
}

$lookups = scholarship_form_lookups($pdo);
$nationalStateId = null;
foreach ($lookups['states'] as $s) {
    if ($s['state_code'] === 'National') $nationalStateId = (int)$s['state_id'];
}

$meta = null;
if ($id) {
    $q = $pdo->prepare("SELECT s.status, s.created_at, s.updated_at, s.import_batch_id, s.verification_date,
            CONCAT_WS(' ', cu.first_name, cu.last_name) AS created_by,
            CONCAT_WS(' ', uu.first_name, uu.last_name) AS updated_by,
            CONCAT_WS(' ', vu.first_name, vu.last_name) AS verified_by,
            b.file_name
        FROM scholarships s
        LEFT JOIN users cu ON cu.user_id = s.created_by_user_id
        LEFT JOIN users uu ON uu.user_id = s.updated_by_user_id
        LEFT JOIN users vu ON vu.user_id = s.verified_by_user_id
        LEFT JOIN import_batches b ON b.import_batch_id = s.import_batch_id
        WHERE s.scholarship_id = ?");
    $q->execute([$id]);
    $meta = $q->fetch();
    $history = $pdo->prepare("SELECT a.action, a.details, a.created_at, CONCAT_WS(' ', u.first_name, u.last_name) AS who
        FROM audit_log a LEFT JOIN users u ON u.user_id = a.user_id
        WHERE a.table_name = 'scholarships' AND a.record_id = ? ORDER BY a.audit_id DESC LIMIT 10");
    $history->execute([$id]);
    $history = $history->fetchAll();
}

$pageTitle = $id ? 'Edit Scholarship' : 'Add Scholarship';

// ---- Small render helpers ---------------------------------------------------
function v(array $values, string $key): string
{
    return e($values[$key] ?? '');
}
function invalid(array $errors, string $key): string
{
    return isset($errors[$key]) ? ' is-invalid' : '';
}
function feedback(array $errors, string $key): string
{
    return '<div class="invalid-feedback" id="err-' . e($key) . '">' . e($errors[$key] ?? '') . '</div>';
}
function text_input(array $values, array $errors, string $key, string $label, array $attrs = []): string
{
    $extra = '';
    foreach ($attrs as $k => $val) $extra .= ' ' . $k . '="' . e($val) . '"';
    return '<label class="form-label" for="' . e($key) . '">' . e($label) . '</label>'
        . '<input class="form-control' . invalid($errors, $key) . '" id="' . e($key) . '" name="' . e($key) . '" value="' . v($values, $key) . '"'
        . ' aria-describedby="err-' . e($key) . '"' . $extra . '>' . feedback($errors, $key);
}
function checkbox_group(string $name, string $legend, array $options, array $selected, array $errors, string $labelPrefix = ''): string
{
    $html = '<fieldset class="mb-3" id="group-' . e($name) . '"><legend class="form-label fs-6 fw-semibold">' . e($legend) . ' <span class="text-danger">*</span></legend>'
        . '<div class="row row-cols-2 row-cols-md-3 g-1 checkbox-group' . (isset($errors[$name]) ? ' is-invalid' : '') . '" data-name="' . e($name) . '">';
    foreach ($options as $o) {
        $oid = $name . '-' . (int)$o['id'];
        $html .= '<div class="col"><div class="form-check">'
            . '<input class="form-check-input" type="checkbox" name="' . e($name) . '[]" id="' . e($oid) . '" value="' . (int)$o['id'] . '"'
            . (in_array((int)$o['id'], $selected, true) ? ' checked' : '') . '>'
            . '<label class="form-check-label" for="' . e($oid) . '">' . e($labelPrefix . $o['label']) . '</label></div></div>';
    }
    return $html . '</div><div class="invalid-feedback d-block group-error" id="err-' . e($name) . '">' . e($errors[$name] ?? '') . '</div></fieldset>';
}

require __DIR__ . '/../includes/header.php';
require __DIR__ . '/../includes/nav.php';
require __DIR__ . '/../includes/dev_banner.php';
?>
<main id="main-content" class="container py-5">
    <nav aria-label="breadcrumb"><ol class="breadcrumb">
        <li class="breadcrumb-item"><a href="admin_scholarships.php">Manage Scholarships</a></li>
        <li class="breadcrumb-item active" aria-current="page"><?= $id ? '#' . $id : 'New' ?></li>
    </ol></nav>
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
        <h1 class="mb-0"><?= $id ? e($existing['scholarship_name']) : 'Add Scholarship' ?></h1>
        <?php if ($id): ?>
            <span class="badge fs-6 <?= $meta['status'] === 'Active' ? 'bg-success' : 'bg-secondary' ?>"><?= e($meta['status']) ?></span>
        <?php endif; ?>
    </div>
    <?php require __DIR__ . '/../includes/flash.php'; ?>
    <?php if ($formError): ?><div class="alert alert-danger" role="alert" id="form-error"><?= e($formError) ?></div><?php endif; ?>

    <div class="row g-4">
        <div class="col-lg-8">
            <form method="post" id="scholarship-form" novalidate>
                <?= csrf_field() ?>
                <input type="hidden" name="action" value="save">

                <section class="content-card mb-4">
                    <h2 class="h5">Basics</h2>
                    <div class="mb-3"><?= text_input($values, $errors, 'scholarship_name', 'Scholarship name *', ['maxlength' => 255, 'required' => 'required']) ?></div>
                    <div class="mb-3">
                        <label class="form-label" for="provider_id">Provider / organization *</label>
                        <select class="form-select<?= invalid($errors, 'provider_id') ?>" id="provider_id" name="provider_id" required aria-describedby="err-provider_id">
                            <option value="">Choose provider…</option>
                            <?php foreach ($lookups['providers'] as $p): ?>
                                <option value="<?= (int)$p['provider_id'] ?>" <?= (string)($values['provider_id'] ?? '') === (string)$p['provider_id'] ? 'selected' : '' ?>>
                                    <?= e($p['provider_name']) ?> (<?= e($p['provider_type_name']) ?>)</option>
                            <?php endforeach; ?>
                        </select>
                        <?= feedback($errors, 'provider_id') ?>
                        <div class="form-text">Missing? <a href="admin_providers.php" target="_blank" rel="noopener">Add a provider</a>, then reload this page.</div>
                    </div>
                    <div class="mb-3"><?= text_input($values, $errors, 'official_url', 'Official scholarship URL *', ['type' => 'url', 'maxlength' => 500, 'required' => 'required', 'placeholder' => 'https://']) ?></div>
                    <div class="row g-3">
                        <div class="col-md-6"><?= text_input($values, $errors, 'discovery_source', 'Discovery source', ['maxlength' => 255, 'placeholder' => 'e.g. BigFuture']) ?></div>
                        <div class="col-md-6"><?= text_input($values, $errors, 'contributing_student', 'Contributing student', ['maxlength' => 150]) ?></div>
                    </div>
                </section>

                <section class="content-card mb-4">
                    <h2 class="h5">Who is eligible</h2>
                    <div class="row g-3 mb-3">
                        <div class="col-md-6">
                            <label class="form-label" for="state_id">State / region *</label>
                            <select class="form-select<?= invalid($errors, 'state_id') ?>" id="state_id" name="state_id" required aria-describedby="err-state_id state-help">
                                <option value="">Choose…</option>
                                <?php foreach ($lookups['states'] as $s): ?>
                                    <option value="<?= (int)$s['state_id'] ?>" <?= (string)($values['state_id'] ?? '') === (string)$s['state_id'] ? 'selected' : '' ?>><?= e($s['state_name']) ?></option>
                                <?php endforeach; ?>
                            </select>
                            <?= feedback($errors, 'state_id') ?>
                            <div class="form-text" id="state-help">Open to residents of 2+ states → choose National.</div>
                        </div>
                        <div class="col-md-6" id="theme-wrap">
                            <label class="form-label" for="national_theme_id">National theme</label>
                            <select class="form-select<?= invalid($errors, 'national_theme_id') ?>" id="national_theme_id" name="national_theme_id" aria-describedby="err-national_theme_id">
                                <option value="">— none —</option>
                                <?php foreach ($lookups['themes'] as $t): ?>
                                    <option value="<?= (int)$t['national_theme_id'] ?>" <?= (string)($values['national_theme_id'] ?? '') === (string)$t['national_theme_id'] ? 'selected' : '' ?>><?= e($t['theme_name']) ?></option>
                                <?php endforeach; ?>
                            </select>
                            <?= feedback($errors, 'national_theme_id') ?>
                        </div>
                    </div>
                    <?= checkbox_group('grades', 'Eligible grades', $lookups['options']['grade_levels'], $selected['grades'], $errors, 'Grade ') ?>
                    <?= checkbox_group('categories', 'Scholarship categories', $lookups['options']['categories'], $selected['categories'], $errors) ?>
                    <?= checkbox_group('fields', 'Fields of study', $lookups['options']['fields_of_study'], $selected['fields'], $errors) ?>
                    <div class="row g-3">
                        <div class="col-md-4"><?= text_input($values, $errors, 'minimum_gpa', 'Minimum GPA', ['inputmode' => 'decimal', 'placeholder' => 'e.g. 3.0']) ?></div>
                    </div>
                    <div class="mt-3">
                        <label class="form-label" for="residency_requirement">Residency requirement</label>
                        <textarea class="form-control<?= invalid($errors, 'residency_requirement') ?>" id="residency_requirement" name="residency_requirement" rows="2" maxlength="5000"><?= v($values, 'residency_requirement') ?></textarea>
                        <?= feedback($errors, 'residency_requirement') ?>
                    </div>
                    <div class="mt-3">
                        <label class="form-label" for="other_eligibility_requirements">Other major eligibility requirements</label>
                        <textarea class="form-control<?= invalid($errors, 'other_eligibility_requirements') ?>" id="other_eligibility_requirements" name="other_eligibility_requirements" rows="3" maxlength="5000"><?= v($values, 'other_eligibility_requirements') ?></textarea>
                        <?= feedback($errors, 'other_eligibility_requirements') ?>
                    </div>
                </section>

                <section class="content-card mb-4">
                    <h2 class="h5">Award</h2>
                    <div class="row g-3">
                        <div class="col-md-4"><?= text_input($values, $errors, 'award_min', 'Minimum award ($)', ['inputmode' => 'decimal']) ?></div>
                        <div class="col-md-4"><?= text_input($values, $errors, 'award_max', 'Maximum award ($)', ['inputmode' => 'decimal']) ?></div>
                        <div class="col-md-4"><?= text_input($values, $errors, 'number_of_awards', 'Number of awards', ['inputmode' => 'numeric']) ?></div>
                        <div class="col-md-4"><?= text_input($values, $errors, 'maximum_potential_value', 'Maximum potential value ($)', ['inputmode' => 'decimal']) ?></div>
                    </div>
                    <div class="form-text">One fixed amount? Enter it as the minimum only. Leave blank if it varies.</div>
                </section>

                <section class="content-card mb-4">
                    <h2 class="h5">Dates</h2>
                    <div class="row g-3">
                        <div class="col-md-4"><?= text_input($values, $errors, 'application_open_date', 'Application opens', ['type' => 'date']) ?></div>
                        <div class="col-md-4">
                            <?= text_input($values, $errors, 'application_deadline', 'Application deadline', ['type' => 'date']) ?>
                            <div class="form-check mt-2">
                                <input class="form-check-input" type="checkbox" id="rolling_deadline" name="rolling_deadline" value="1" <?= !empty($values['rolling_deadline']) ? 'checked' : '' ?>>
                                <label class="form-check-label" for="rolling_deadline">Rolling / no fixed deadline</label>
                            </div>
                        </div>
                        <div class="col-md-4"><?= text_input($values, $errors, 'verification_date', 'Verification date *', ['type' => 'date', 'required' => 'required', 'max' => date('Y-m-d')]) ?></div>
                    </div>
                </section>

                <section class="content-card mb-4">
                    <h2 class="h5">Requirements</h2>
                    <div class="row g-3">
                        <?php foreach (YES_NO_FIELDS as $key => $label): ?>
                            <div class="col-sm-6 col-md-4">
                                <label class="form-label" for="<?= e($key) ?>"><?= e($label) ?></label>
                                <select class="form-select<?= invalid($errors, $key) ?>" id="<?= e($key) ?>" name="<?= e($key) ?>">
                                    <?php foreach (YES_NO_VALUES as $opt): ?>
                                        <option <?= ($values[$key] ?? 'Unknown') === $opt ? 'selected' : '' ?>><?= $opt ?></option>
                                    <?php endforeach; ?>
                                </select>
                                <?= feedback($errors, $key) ?>
                            </div>
                        <?php endforeach; ?>
                        <div class="col-sm-6 col-md-4">
                            <label class="form-label" for="application_method">Application method</label>
                            <select class="form-select<?= invalid($errors, 'application_method') ?>" id="application_method" name="application_method">
                                <option value="">Unknown</option>
                                <?php foreach (APPLICATION_METHODS as $m): ?>
                                    <option <?= ($values['application_method'] ?? '') === $m ? 'selected' : '' ?>><?= $m ?></option>
                                <?php endforeach; ?>
                            </select>
                            <?= feedback($errors, 'application_method') ?>
                        </div>
                    </div>
                </section>

                <section class="content-card mb-4">
                    <h2 class="h5">Notes</h2>
                    <label class="visually-hidden" for="notes">Notes</label>
                    <textarea class="form-control<?= invalid($errors, 'notes') ?>" id="notes" name="notes" rows="4" maxlength="5000"><?= v($values, 'notes') ?></textarea>
                    <?= feedback($errors, 'notes') ?>
                </section>

                <div class="d-flex gap-2">
                    <button class="btn btn-primary px-4" type="submit"><?= $id ? 'Save changes' : 'Create scholarship' ?></button>
                    <a class="btn btn-outline-secondary scholarship-cancel" href="admin_scholarships.php">Cancel</a>
                </div>
            </form>
        </div>

        <aside class="col-lg-4">
            <?php if ($id): ?>
                <section class="content-card mb-4">
                    <h2 class="h5">Record</h2>
                    <dl class="small mb-3">
                        <dt>Official page</dt>
                        <dd><a href="<?= e($existing['official_url']) ?>" target="_blank" rel="noopener noreferrer">Open provider page ↗</a></dd>
                        <dt>Last verified</dt>
                        <dd class="<?= is_stale($meta['verification_date']) ? 'text-danger fw-semibold' : '' ?>">
                            <?= e($meta['verification_date']) ?><?= $meta['verified_by'] ? ' by ' . e($meta['verified_by']) : '' ?>
                            <?= is_stale($meta['verification_date']) ? '(older than 6 months)' : '' ?></dd>
                        <dt>Created</dt><dd><?= e($meta['created_at']) ?><?= $meta['created_by'] ? ' by ' . e($meta['created_by']) : '' ?></dd>
                        <dt>Last updated</dt><dd><?= e($meta['updated_at']) ?><?= $meta['updated_by'] ? ' by ' . e($meta['updated_by']) : '' ?></dd>
                        <?php if ($meta['import_batch_id']): ?>
                            <dt>Imported from</dt><dd><a href="import_validation.php?batch=<?= (int)$meta['import_batch_id'] ?>">Batch #<?= (int)$meta['import_batch_id'] ?></a> <?= e($meta['file_name']) ?></dd>
                        <?php endif; ?>
                    </dl>
                    <form method="post" class="mb-2">
                        <?= csrf_field() ?><input type="hidden" name="action" value="verify">
                        <button class="btn btn-success w-100" type="submit">Mark verified today</button>
                    </form>
                    <?php if ($meta['status'] === 'Active'): ?>
                        <form method="post" data-confirm="Archive this scholarship? Families will no longer see it. You can restore it later.">
                            <?= csrf_field() ?><input type="hidden" name="action" value="archive">
                            <button class="btn btn-outline-danger w-100" type="submit">Archive</button>
                        </form>
                    <?php else: ?>
                        <form method="post">
                            <?= csrf_field() ?><input type="hidden" name="action" value="restore">
                            <button class="btn btn-outline-primary w-100" type="submit">Restore</button>
                        </form>
                    <?php endif; ?>
                </section>
                <section class="content-card">
                    <h2 class="h5">Recent changes</h2>
                    <?php if (!$history): ?><p class="small text-muted mb-0">No changes logged yet.</p><?php endif; ?>
                    <ul class="list-unstyled small mb-0">
                        <?php foreach ($history as $h): $d = json_decode((string)$h['details'], true); ?>
                            <li class="mb-2">
                                <strong><?= e(ucfirst(str_replace('_', ' ', $h['action']))) ?></strong>
                                <span class="text-muted"><?= e($h['created_at']) ?><?= $h['who'] ? ' · ' . e($h['who']) : '' ?></span>
                                <?php if (is_array($d) && isset($d['changed'])): ?>
                                    <div class="text-muted">Changed: <?= e(implode(', ', array_keys($d['changed']))) ?></div>
                                <?php endif; ?>
                            </li>
                        <?php endforeach; ?>
                    </ul>
                    <a class="small" href="admin_audit_log.php?table=scholarships&amp;record=<?= (int)$id ?>">Full history</a>
                </section>
            <?php else: ?>
                <section class="content-card">
                    <h2 class="h5">Tips</h2>
                    <ul class="small mb-0">
                        <li>Fields marked * are required.</li>
                        <li>Use the official provider page, not an aggregator, as the URL.</li>
                        <li>Choose <strong>General/Undecided</strong> when any field of study qualifies.</li>
                        <li>Middle school / high school / both is worked out from the grades.</li>
                    </ul>
                </section>
            <?php endif; ?>
        </aside>
    </div>
</main>
<?php
$nationalJs = json_encode($nationalStateId);
$pageScript = <<<JS
const NATIONAL_STATE_ID = {$nationalJs};
JS;
$pageScript .= <<<'JS'

// ---- Client-side validation: mirrors validate_scholarship() in includes/scholarship_form.php
const MONEY = /^\$?\s*\d{1,3}(,\d{3})*(\.\d{1,2})?$|^\$?\s*\d+(\.\d{1,2})?$/;
const DATE = /^\d{4}-\d{2}-\d{2}$/;

function setError($el, message) {
    $el.toggleClass('is-invalid', !!message);
    $('#err-' + $el.attr('name')).text(message || '');
}
function setGroupError(name, message) {
    $('.checkbox-group[data-name="' + name + '"]').toggleClass('is-invalid', !!message);
    $('#err-' + name).text(message || '');
}
function moneyValue(id) {
    const v = $.trim($('#' + id).val());
    return v === '' ? null : parseFloat(v.replace(/[$,\s]/g, ''));
}

function validateForm() {
    let errors = 0;
    const check = (id, message) => { setError($('#' + id), message); if (message) errors++; };

    const name = $.trim($('#scholarship_name').val());
    check('scholarship_name', name === '' ? 'Scholarship name is required.' : (name.length > 255 ? 'Name must be 255 characters or fewer.' : ''));

    const url = $.trim($('#official_url').val());
    check('official_url', url === '' ? 'Official scholarship URL is required.'
        : (!/^https?:\/\/[^\s/$.?#].[^\s]*$/i.test(url) ? 'Enter a complete http:// or https:// address.' : ''));

    check('provider_id', $('#provider_id').val() ? '' : 'Choose a provider. Add new providers on the Providers page.');
    check('state_id', $('#state_id').val() ? '' : 'Choose a state or National.');

    const isNational = String($('#state_id').val()) === String(NATIONAL_STATE_ID);
    check('national_theme_id', ($('#national_theme_id').val() && $('#state_id').val() && !isNational)
        ? 'A national theme only applies when State is "National".' : '');

    ['award_min', 'award_max', 'maximum_potential_value'].forEach(function (id) {
        const v = $.trim($('#' + id).val());
        check(id, v !== '' && (!MONEY.test(v) || parseFloat(v.replace(/[$,\s]/g, '')) > 99999999.99) ? 'Enter a dollar amount (e.g. 1000 or 1,000.50).' : '');
    });
    const min = moneyValue('award_min'), max = moneyValue('award_max');
    if (!$('#award_max').hasClass('is-invalid') && min !== null && max !== null && min > max) {
        check('award_max', 'Maximum award must be greater than or equal to the minimum.');
    }

    const n = $.trim($('#number_of_awards').val());
    check('number_of_awards', n !== '' && !/^\d+$/.test(n) ? 'Number of awards must be a whole number.' : '');

    const gpa = $.trim($('#minimum_gpa').val());
    check('minimum_gpa', gpa !== '' && (!/^\d(\.\d{1,2})?$/.test(gpa) || parseFloat(gpa) > 5) ? 'Minimum GPA must be a number from 0 to 5 (e.g. 3.0).' : '');

    const rolling = $('#rolling_deadline').is(':checked');
    const open = $('#application_open_date').val(), deadline = $('#application_deadline').val(), verified = $('#verification_date').val();
    check('application_deadline', !rolling && !deadline ? 'Enter a deadline, or tick "Rolling / no fixed deadline".'
        : (deadline && !DATE.test(deadline) ? 'Deadline must be a valid date.' : ''));
    check('application_open_date', open && deadline && !rolling && open > deadline ? 'Open date must be on or before the deadline.' : '');
    const today = new Date().toISOString().slice(0, 10);
    check('verification_date', !verified ? 'Verification date is required.' : (verified > today ? 'Verification date cannot be in the future.' : ''));

    const groups = { grades: 'Select at least one eligible grade.', categories: 'Select at least one category.',
                     fields: 'Select at least one field of study (use General/Undecided for "any").' };
    $.each(groups, function (group, message) {
        const none = $('input[name="' + group + '[]"]:checked').length === 0;
        setGroupError(group, none ? message : '');
        if (none) errors++;
    });
    return errors;
}

function toggleDeadline() {
    const rolling = $('#rolling_deadline').is(':checked');
    $('#application_deadline').prop('disabled', rolling);
    if (rolling) setError($('#application_deadline'), '');
}
function toggleTheme() {
    const isNational = String($('#state_id').val()) === String(NATIONAL_STATE_ID);
    $('#theme-wrap').toggleClass('opacity-50', !isNational);
}
$('#rolling_deadline').on('change', toggleDeadline);
$('#state_id').on('change', toggleTheme);
toggleDeadline();
toggleTheme();

$('#scholarship-form').on('submit', function (event) {
    const count = validateForm();
    if (count) {
        event.preventDefault();
        $('#form-error').remove();
        $('<div class="alert alert-danger" role="alert" id="form-error"></div>')
            .text('Please fix the ' + count + ' highlighted field(s).').insertBefore('#scholarship-form');
        $('.is-invalid').first().find('input').addBack('input,select,textarea').first().trigger('focus');
        $('html, body').animate({ scrollTop: $('#form-error').offset().top - 20 }, 150);
    }
});
// Re-validate a field when the admin fixes it.
$('#scholarship-form').on('change blur', 'input, select, textarea', function () {
    if ($('#scholarship-form .is-invalid').length) validateForm();
});
JS;
require __DIR__ . '/../includes/footer.php';
