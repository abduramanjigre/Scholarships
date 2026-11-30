<?php
/**
 * Scholarship create/edit: field definitions, server-side validation (FR-ADM-02)
 * and saving with an audit diff (FR-SA-05).
 * Requires db.php, security.php, auth.php, admin_helpers.php and the import library.
 */
require_once __DIR__ . '/../src/import/scholarship_import.php';

const YES_NO_FIELDS = [
    'renewable' => 'Renewable',
    'financial_need_required' => 'Financial need required',
    'essay_required' => 'Essay required',
    'recommendation_required' => 'Recommendation required',
    'transcript_test_required' => 'Transcript / test score required',
    'community_service_requirement' => 'Community service requirement',
    'leadership_requirement' => 'Leadership requirement',
];
const YES_NO_VALUES = ['Yes', 'No', 'Unknown'];
const APPLICATION_METHODS = ['Online Form', 'Email', 'Mail', 'Other'];

/** Columns written by the form (status / batch / created_* are managed elsewhere). */
const SCHOLARSHIP_FORM_COLUMNS = [
    'scholarship_name', 'provider_id', 'official_url', 'normalized_url', 'discovery_source',
    'state_id', 'national_vs_local', 'middle_high_both', 'national_theme_id', 'contributing_student',
    'award_min', 'award_max', 'number_of_awards', 'renewable', 'maximum_potential_value',
    'application_open_date', 'application_deadline', 'rolling_deadline',
    'residency_requirement', 'minimum_gpa',
    'financial_need_required', 'essay_required', 'recommendation_required', 'transcript_test_required',
    'community_service_requirement', 'leadership_requirement',
    'other_eligibility_requirements', 'application_method', 'verification_date', 'notes',
];

/** Dropdown data for the form. */
function scholarship_form_lookups(PDO $pdo): array
{
    return [
        'providers' => $pdo->query('SELECT p.provider_id, p.provider_name, pt.provider_type_name FROM providers p JOIN provider_types pt ON pt.provider_type_id = p.provider_type_id ORDER BY p.provider_name')->fetchAll(),
        // National first, then states alphabetically
        'states' => $pdo->query("SELECT state_id, state_code, state_name FROM states ORDER BY state_code = 'National' DESC, state_name")->fetchAll(),
        'themes' => $pdo->query('SELECT national_theme_id, theme_name FROM national_themes ORDER BY theme_name')->fetchAll(),
        'options' => reference_options($pdo),
    ];
}

/** Empty record for the create form. */
function blank_scholarship(): array
{
    $row = array_fill_keys(SCHOLARSHIP_FORM_COLUMNS, null);
    foreach (array_keys(YES_NO_FIELDS) as $f) {
        $row[$f] = 'Unknown';
    }
    $row['rolling_deadline'] = 0;
    $row['verification_date'] = date('Y-m-d');
    $row['scholarship_id'] = null;
    $row['status'] = 'Active';
    return $row;
}

/** Trimmed string, or null when empty. */
function form_text(array $in, string $key): ?string
{
    $v = trim(str_replace("\xC2\xA0", ' ', (string)($in[$key] ?? '')));
    return $v === '' ? null : $v;
}

/**
 * Validate the submitted form.
 * @return array{0: array, 1: array, 2: array} [$data, $relations, $errors]  ($errors keyed by field name)
 */
function validate_scholarship(PDO $pdo, array $in, ?int $selfId): array
{
    $err = [];
    $d = [];

    // --- Required text ---------------------------------------------------
    $d['scholarship_name'] = form_text($in, 'scholarship_name');
    if ($d['scholarship_name'] === null) {
        $err['scholarship_name'] = 'Scholarship name is required.';
    } elseif (mb_strlen($d['scholarship_name']) > 255) {
        $err['scholarship_name'] = 'Name must be 255 characters or fewer.';
    }

    // --- Official URL: same rule as the importer; blocks javascript: etc. ---
    $d['official_url'] = form_text($in, 'official_url');
    $d['normalized_url'] = null;
    if ($d['official_url'] === null) {
        $err['official_url'] = 'Official scholarship URL is required.';
    } else {
        try {
            $d['normalized_url'] = \ScholarshipImport\DuplicateChecker::normalize($d['official_url']);
            // Same duplicate rule as the importer: name + official URL (active_key).
            if (($d['scholarship_name'] ?? null) !== null) {
                $q = $pdo->prepare("SELECT scholarship_id, scholarship_name FROM scholarships
                    WHERE active_key = SHA2(CONCAT(?, '|', LOWER(TRIM(?))), 256) AND scholarship_id <> ?");
                $q->execute([$d['normalized_url'], $d['scholarship_name'], $selfId ?? 0]);
                if ($other = $q->fetch()) {
                    $err['official_url'] = 'Another active scholarship already has this name and URL (#'
                        . $other['scholarship_id'] . ' ' . $other['scholarship_name'] . ').';
                }
            }
        } catch (InvalidArgumentException $e) {
            $err['official_url'] = $e->getMessage();
        }
    }

    $d['discovery_source'] = form_text($in, 'discovery_source');
    if ($d['discovery_source'] !== null && mb_strlen($d['discovery_source']) > 255) {
        $err['discovery_source'] = 'Discovery source must be 255 characters or fewer.';
    }

    $d['contributing_student'] = form_text($in, 'contributing_student');
    if ($d['contributing_student'] !== null && mb_strlen($d['contributing_student']) > 150) {
        $err['contributing_student'] = 'Contributing student must be 150 characters or fewer.';
    }

    // --- Provider (FK) ------------------------------------------------------
    $d['provider_id'] = positive_int($in['provider_id'] ?? null);
    $q = $pdo->prepare('SELECT 1 FROM providers WHERE provider_id = ?');
    $q->execute([$d['provider_id'] ?? 0]);
    if (!$q->fetchColumn()) {
        $err['provider_id'] = 'Choose a provider. Add new providers on the Providers page.';
    }

    // --- State: national_vs_local is derived from it ------------------------
    $d['state_id'] = positive_int($in['state_id'] ?? null);
    $q = $pdo->prepare('SELECT state_code FROM states WHERE state_id = ?');
    $q->execute([$d['state_id'] ?? 0]);
    $stateCode = $q->fetchColumn();
    if ($stateCode === false) {
        $err['state_id'] = 'Choose a state or National.';
        $d['national_vs_local'] = null;
    } else {
        $d['national_vs_local'] = $stateCode === 'National' ? 'National' : 'State/Local';
    }

    // --- National theme (only for national scholarships) --------------------
    $d['national_theme_id'] = positive_int($in['national_theme_id'] ?? null);
    if ($d['national_theme_id'] !== null) {
        $q = $pdo->prepare('SELECT 1 FROM national_themes WHERE national_theme_id = ?');
        $q->execute([$d['national_theme_id']]);
        if (!$q->fetchColumn()) {
            $err['national_theme_id'] = 'Choose a valid national theme.';
        } elseif ($d['national_vs_local'] === 'State/Local') {
            $err['national_theme_id'] = 'A national theme only applies when State is "National".';
        }
    }

    // --- Money ------------------------------------------------------------
    foreach (['award_min' => 'Minimum award', 'award_max' => 'Maximum award', 'maximum_potential_value' => 'Maximum potential value'] as $f => $label) {
        $raw = str_replace([',', '$'], '', (string)form_text($in, $f));
        if ($raw === '') {
            $d[$f] = null;
        } elseif (!is_numeric($raw) || (float)$raw < 0 || (float)$raw > 99999999.99) {
            $d[$f] = null;
            $err[$f] = $label . ' must be a dollar amount (e.g. 1000 or 1,000.50).';
        } else {
            $d[$f] = round((float)$raw, 2);
        }
    }
    if (!isset($err['award_min']) && !isset($err['award_max'])) {
        if ($d['award_min'] !== null && $d['award_max'] === null) {
            $d['award_max'] = $d['award_min'];          // single amount
        } elseif ($d['award_min'] === null && $d['award_max'] !== null) {
            $d['award_min'] = $d['award_max'];
        } elseif ($d['award_min'] !== null && $d['award_min'] > $d['award_max']) {
            $err['award_max'] = 'Maximum award must be greater than or equal to the minimum.';
        }
    }

    // --- Counts / GPA -----------------------------------------------------
    $raw = form_text($in, 'number_of_awards');
    $d['number_of_awards'] = null;
    if ($raw !== null) {
        if (!ctype_digit($raw) || (int)$raw > 100000) {
            $err['number_of_awards'] = 'Number of awards must be a whole number.';
        } else {
            $d['number_of_awards'] = (int)$raw;
        }
    }

    $raw = form_text($in, 'minimum_gpa');
    $d['minimum_gpa'] = null;
    if ($raw !== null) {
        if (!preg_match('/^\d(\.\d{1,2})?$/', $raw) || (float)$raw > 5) {
            $err['minimum_gpa'] = 'Minimum GPA must be a number from 0 to 5 (e.g. 3.0).';
        } else {
            $d['minimum_gpa'] = (float)$raw;
        }
    }

    // --- Dates ------------------------------------------------------------
    foreach (['application_open_date' => 'Open date', 'application_deadline' => 'Deadline', 'verification_date' => 'Verification date'] as $f => $label) {
        $raw = form_text($in, $f);
        $d[$f] = null;
        if ($raw !== null) {
            $dt = DateTime::createFromFormat('!Y-m-d', $raw);
            if (!$dt || $dt->format('Y-m-d') !== $raw) {
                $err[$f] = $label . ' must be a valid date (YYYY-MM-DD).';
            } else {
                $d[$f] = $raw;
            }
        }
    }
    $d['rolling_deadline'] = !empty($in['rolling_deadline']) ? 1 : 0;
    if ($d['rolling_deadline']) {
        $d['application_deadline'] = null;
    } elseif ($d['application_deadline'] === null && !isset($err['application_deadline'])) {
        $err['application_deadline'] = 'Enter a deadline, or tick "Rolling / no fixed deadline".';
    }
    if ($d['verification_date'] === null && !isset($err['verification_date'])) {
        $err['verification_date'] = 'Verification date is required.';
    } elseif ($d['verification_date'] !== null && $d['verification_date'] > date('Y-m-d')) {
        $err['verification_date'] = 'Verification date cannot be in the future.';
    }
    if ($d['application_open_date'] && $d['application_deadline'] && $d['application_open_date'] > $d['application_deadline']) {
        $err['application_open_date'] = 'Open date must be on or before the deadline.';
    }

    // --- Enums ------------------------------------------------------------
    foreach (array_keys(YES_NO_FIELDS) as $f) {
        $v = (string)($in[$f] ?? 'Unknown');
        if (!in_array($v, YES_NO_VALUES, true)) {
            $err[$f] = 'Choose Yes, No, or Unknown.';
            $v = 'Unknown';
        }
        $d[$f] = $v;
    }
    $method = form_text($in, 'application_method');
    if ($method !== null && !in_array($method, APPLICATION_METHODS, true)) {
        $err['application_method'] = 'Choose an application method.';
        $method = null;
    }
    $d['application_method'] = $method;

    // --- Long text --------------------------------------------------------
    foreach (['residency_requirement', 'other_eligibility_requirements', 'notes'] as $f) {
        $d[$f] = form_text($in, $f);
        if ($d[$f] !== null && mb_strlen($d[$f]) > 5000) {
            $err[$f] = 'Keep this under 5,000 characters.';
        }
    }

    // --- Many-to-many -----------------------------------------------------
    $relations = ['grades' => [], 'categories' => [], 'fields' => []];
    $relDefs = [
        'grades' => ['grade_levels', 'grade_level_id', 'Select at least one eligible grade.'],
        'categories' => ['categories', 'category_id', 'Select at least one category.'],
        'fields' => ['fields_of_study', 'field_id', 'Select at least one field of study (use General/Undecided for "any").'],
    ];
    foreach ($relDefs as $key => [$table, $col, $requiredMsg]) {
        try {
            $relations[$key] = validate_ids($pdo, $in[$key] ?? [], $table, $col);
            if (!$relations[$key]) {
                $err[$key] = $requiredMsg;
            }
        } catch (InvalidArgumentException $e) {
            $err[$key] = $e->getMessage();
        }
    }

    // middle_high_both is derived from the grade numbers (same rule as the importer)
    $d['middle_high_both'] = null;
    if ($relations['grades']) {
        $marks = implode(',', array_fill(0, count($relations['grades']), '?'));
        $q = $pdo->prepare("SELECT MIN(grade_number), MAX(grade_number) FROM grade_levels WHERE grade_level_id IN ($marks)");
        $q->execute($relations['grades']);
        [$min, $max] = $q->fetch(PDO::FETCH_NUM);
        $d['middle_high_both'] = ($min < 9 && $max >= 9) ? 'Both' : ($min < 9 ? 'Middle School' : 'High School');
    }

    return [$d, $relations, $err];
}

/** Current values of a scholarship (+ relation IDs) for the audit diff. */
function scholarship_snapshot(PDO $pdo, int $id): ?array
{
    $q = $pdo->prepare('SELECT * FROM scholarships WHERE scholarship_id = ?');
    $q->execute([$id]);
    $row = $q->fetch();
    if (!$row) {
        return null;
    }
    return $row + selected_relations($pdo, $id);
}

/**
 * Insert or update a scholarship in one transaction and write ONE audit entry
 * whose details list the changed fields (old -> new).
 */
function save_scholarship(PDO $pdo, array $data, array $relations, ?int $id): int
{
    $uid = acting_user_id();
    $pdo->beginTransaction();
    try {
        $cols = SCHOLARSHIP_FORM_COLUMNS;
        $vals = array_map(static fn($c) => $data[$c] ?? null, $cols);

        if ($id === null) {
            $sql = 'INSERT INTO scholarships (' . implode(',', $cols) . ', created_by_user_id, updated_by_user_id, verified_by_user_id) VALUES ('
                . implode(',', array_fill(0, count($cols), '?')) . ', ?, ?, ?)';
            $pdo->prepare($sql)->execute(array_merge($vals, [$uid, $uid, $uid]));
            $id = (int)$pdo->lastInsertId();
            save_relations($pdo, $id, $relations);
            admin_log($pdo, 'create', 'scholarships', $id, 'Created scholarship: ' . $data['scholarship_name']);
        } else {
            $before = scholarship_snapshot($pdo, $id);
            if ($before === null) {
                throw new InvalidArgumentException('Scholarship no longer exists.');
            }
            $set = implode(', ', array_map(static fn($c) => "$c = ?", $cols));
            $pdo->prepare("UPDATE scholarships SET $set, updated_by_user_id = ? WHERE scholarship_id = ?")
                ->execute(array_merge($vals, [$uid, $id]));
            save_relations($pdo, $id, $relations);

            $after = $data + $relations;
            $diff = [];
            foreach (array_merge($cols, ['grades', 'categories', 'fields']) as $c) {
                $old = $before[$c] ?? null;
                $new = $after[$c] ?? null;
                if (is_array($old) || is_array($new)) {
                    $o = (array)$old; $n = (array)$new; sort($o); sort($n);
                    if ($o !== $n) $diff[$c] = ['old' => $o, 'new' => $n];
                } elseif ((string)$old !== (string)$new && !(is_numeric($old) && is_numeric($new) && (float)$old === (float)$new)) {
                    $diff[$c] = ['old' => $old, 'new' => $new];
                }
            }
            if ($diff) {
                admin_log($pdo, 'edit', 'scholarships', $id, ['changed' => $diff]);
            }
        }
        $pdo->commit();
        return $id;
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) $pdo->rollBack();
        throw $e;
    }
}

/** Archive / restore / verify one or many scholarships with one audit row each. */
function scholarship_bulk_action(PDO $pdo, string $action, array $ids, ?int $themeId = null): int
{
    $ids = array_values(array_unique(array_filter(array_map('intval', $ids), static fn($i) => $i > 0)));
    if (!$ids || count($ids) > 1000) {
        throw new InvalidArgumentException('Select between 1 and 1,000 scholarships.');
    }
    $in = implode(',', array_fill(0, count($ids), '?'));
    $uid = acting_user_id();

    switch ($action) {
        case 'archive':
            $sql = "UPDATE scholarships SET status = 'Archived', updated_by_user_id = ? WHERE status = 'Active' AND scholarship_id IN ($in)";
            $params = array_merge([$uid], $ids);
            break;
        case 'restore':
            // Restoring fails if another ACTIVE record now has the same name and URL (uq_active_key).
            $sql = "UPDATE scholarships SET status = 'Active', updated_by_user_id = ? WHERE status = 'Archived' AND scholarship_id IN ($in)";
            $params = array_merge([$uid], $ids);
            break;
        case 'verify':
            $sql = "UPDATE scholarships SET verification_date = CURDATE(), verified_by_user_id = ?, updated_by_user_id = ? WHERE scholarship_id IN ($in)";
            $params = array_merge([$uid, $uid], $ids);
            break;
        case 'set_theme':
            if ($themeId === null) {
                throw new InvalidArgumentException('Choose a national theme to apply.');
            }
            $q = $pdo->prepare('SELECT 1 FROM national_themes WHERE national_theme_id = ?');
            $q->execute([$themeId]);
            if (!$q->fetchColumn()) {
                throw new InvalidArgumentException('Choose a valid national theme.');
            }
            // Only national scholarships can carry a theme.
            $sql = "UPDATE scholarships SET national_theme_id = ?, updated_by_user_id = ? WHERE national_vs_local = 'National' AND scholarship_id IN ($in)";
            $params = array_merge([$themeId, $uid], $ids);
            break;
        default:
            throw new InvalidArgumentException('Unknown action.');
    }

    $pdo->beginTransaction();
    try {
        // Find which rows will actually change, so the audit log is accurate.
        // Every WHERE clause above uses only the ID list as parameters.
        $where = substr($sql, strpos($sql, 'WHERE') + 6);
        $q = $pdo->prepare("SELECT scholarship_id FROM scholarships WHERE $where FOR UPDATE");
        $q->execute($ids);
        $affected = array_map('intval', $q->fetchAll(PDO::FETCH_COLUMN));

        $pdo->prepare($sql)->execute($params);
        foreach ($affected as $id) {
            admin_log($pdo, $action, 'scholarships', $id, $action === 'set_theme' ? ['national_theme_id' => $themeId] : '');
        }
        $pdo->commit();
        return count($affected);
    } catch (PDOException $e) {
        $pdo->rollBack();
        if ($action === 'restore' && $e->getCode() === '23000') {
            throw new InvalidArgumentException('Cannot restore: another active scholarship already uses the same official URL. Archive or edit that one first.');
        }
        throw $e;
    }
}
