<?php
/**
 * Admin helpers shared by the scholarship, provider and import pages.
 * Requires db.php, security.php and auth.php to be loaded first.
 */

/** Acting user for audit columns. Iteration 7: becomes the logged-in user. */
function acting_user_id(): ?int
{
    return current_user_id();
}

/**
 * Write one audit_log row (FR-SA-05).
 * $details may be a string or an array (stored as JSON, e.g. a field diff).
 */
function admin_log(PDO $pdo, string $action, string $table, ?int $recordId, $details = ''): void
{
    if (is_array($details)) {
        $details = json_encode($details, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
    }
    $q = $pdo->prepare('INSERT INTO audit_log (user_id, action, table_name, record_id, details) VALUES (?, ?, ?, ?, ?)');
    $q->execute([acting_user_id(), $action, $table, $recordId, $details]);
}

/** Lookup lists for the grade / category / field checkboxes. */
function reference_options(PDO $pdo): array
{
    return [
        'grade_levels' => $pdo->query('SELECT grade_level_id AS id, grade_number AS label FROM grade_levels ORDER BY grade_number')->fetchAll(),
        'categories' => $pdo->query('SELECT category_id AS id, category_name AS label FROM categories ORDER BY category_name')->fetchAll(),
        'fields_of_study' => $pdo->query('SELECT field_id AS id, field_name AS label FROM fields_of_study ORDER BY field_name')->fetchAll(),
    ];
}

/** Currently linked grade/category/field IDs for one scholarship. */
function selected_relations(PDO $pdo, int $scholarshipId): array
{
    $map = [
        'grades' => ['scholarship_grades', 'grade_level_id'],
        'categories' => ['scholarship_categories', 'category_id'],
        'fields' => ['scholarship_fields', 'field_id'],
    ];
    $out = [];
    foreach ($map as $key => [$table, $column]) {
        $q = $pdo->prepare("SELECT $column FROM $table WHERE scholarship_id = ?");
        $q->execute([$scholarshipId]);
        $out[$key] = array_map('intval', $q->fetchAll(PDO::FETCH_COLUMN));
    }
    return $out;
}

/** Validate submitted IDs exist in a lookup table. Table/column names are code constants, never user input. */
function validate_ids(PDO $pdo, $submitted, string $table, string $idColumn): array
{
    if (!is_array($submitted)) {
        throw new InvalidArgumentException('Invalid selection.');
    }
    if (count($submitted) > 100) {
        throw new InvalidArgumentException('Too many selections.');
    }
    $ids = [];
    foreach ($submitted as $raw) {
        if (!is_scalar($raw) || !ctype_digit((string)$raw) || (int)$raw < 1) {
            throw new InvalidArgumentException('Invalid selection.');
        }
        $ids[] = (int)$raw;
    }
    $ids = array_values(array_unique($ids));
    if (!$ids) {
        return [];
    }
    $marks = implode(',', array_fill(0, count($ids), '?'));
    $q = $pdo->prepare("SELECT $idColumn FROM $table WHERE $idColumn IN ($marks)");
    $q->execute($ids);
    if (count($q->fetchAll(PDO::FETCH_COLUMN)) !== count($ids)) {
        throw new InvalidArgumentException('One or more selections do not exist.');
    }
    return $ids;
}

/**
 * Replace a scholarship's grade/category/field links.
 * $relations = ['grades' => [ids], 'categories' => [ids], 'fields' => [ids]] (already validated).
 * Caller must hold an open transaction and writes the audit entry.
 */
function save_relations(PDO $pdo, int $scholarshipId, array $relations): void
{
    $defs = [
        'grades' => ['grade_level_id', 'scholarship_grades'],
        'categories' => ['category_id', 'scholarship_categories'],
        'fields' => ['field_id', 'scholarship_fields'],
    ];
    foreach ($defs as $key => [$col, $join]) {
        $pdo->prepare("DELETE FROM $join WHERE scholarship_id = ?")->execute([$scholarshipId]);
        $ins = $pdo->prepare("INSERT INTO $join (scholarship_id, $col) VALUES (?, ?)");
        foreach ($relations[$key] ?? [] as $id) {
            $ins->execute([$scholarshipId, $id]);
        }
    }
}

/** Positive int from GET/POST or null. */
function positive_int($value): ?int
{
    $v = filter_var($value, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
    return $v === false ? null : $v;
}

/** Display helpers shared by public and admin pages. */
function money_value($min, $max): string
{
    if ($min === null && $max === null) return 'Varies';
    if ($min !== null && $max !== null && (float)$min !== (float)$max) {
        return '$' . number_format((float)$min, 0) . ' – $' . number_format((float)$max, 0);
    }
    return '$' . number_format((float)($max ?? $min), 0);
}

function deadline_value($date, $rolling): string
{
    if ((int)$rolling === 1) return 'Rolling';
    if (!$date) return 'Not listed';
    $ts = strtotime((string)$date);
    return $ts ? date('M j, Y', $ts) : (string)$date;
}

/** True when a verification date is older than 6 months (FR-DQ-01 "stale"). */
function is_stale($verificationDate): bool
{
    return $verificationDate && strtotime((string)$verificationDate) < strtotime('-6 months');
}
