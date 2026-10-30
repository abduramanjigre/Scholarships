<?php
declare(strict_types=1);

/**
 * Records anonymous scholarship searches.
 *
 * Only state, grade, and field filters are stored.
 * No user ID or free-text keyword is recorded.
 *
 * @return bool True if a search was logged; false otherwise.
 */
function log_anonymous_search(
    PDO $pdo,
    ?int $stateId,
    ?int $gradeId,
    ?int $fieldId
): bool {
    if ($stateId === null && $gradeId === null && $fieldId === null) {
        return false;
    }

    try {
        $stmt = $pdo->prepare(
            'INSERT INTO search_log
                (user_id, search_terms, state_filter, grade_filter, field_filter)
             VALUES
                (NULL, NULL, :state, :grade, :field)'
        );

        $stmt->execute([
            ':state' => $stateId !== null ? (string) $stateId : null,
            ':grade' => $gradeId !== null ? (string) $gradeId : null,
            ':field' => $fieldId !== null ? (string) $fieldId : null,
        ]);

        return true;
    } catch (PDOException $exception) {
        // Logging must never prevent scholarship search results from appearing.
        return false;
    }
}
