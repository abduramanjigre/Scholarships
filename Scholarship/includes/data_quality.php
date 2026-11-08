<?php

declare(strict_types=1);

/**
 * Find active scholarships with a past fixed deadline.
 */
function find_expired_scholarships(PDO $pdo): array
{
    $sql = "
        SELECT
            s.scholarship_id,
            s.scholarship_name,
            p.provider_name,
            s.application_deadline
        FROM scholarships AS s
        JOIN providers AS p ON p.provider_id = s.provider_id
        WHERE s.status = 'Active'
          AND s.rolling_deadline = 0
          AND s.application_deadline IS NOT NULL
          AND s.application_deadline < CURRENT_DATE
        ORDER BY s.application_deadline ASC, s.scholarship_name ASC
    ";

    return $pdo->query($sql)->fetchAll(PDO::FETCH_ASSOC);
}

/**
 * Find active scholarships verified more than six months ago.
 */
function find_stale_scholarships(PDO $pdo): array
{
    $sql = "
        SELECT
            s.scholarship_id,
            s.scholarship_name,
            p.provider_name,
            s.verification_date
        FROM scholarships AS s
        JOIN providers AS p ON p.provider_id = s.provider_id
        WHERE s.status = 'Active'
          AND s.verification_date < DATE_SUB(CURRENT_DATE, INTERVAL 6 MONTH)
        ORDER BY s.verification_date ASC, s.scholarship_name ASC
    ";

    return $pdo->query($sql)->fetchAll(PDO::FETCH_ASSOC);
}
/**
 * Find active scholarships missing information selected for review.
 */
function find_missing_fields(PDO $pdo): array
{
    $sql = "
        SELECT
            s.scholarship_id,
            s.scholarship_name,
            p.provider_name,
            CASE
                WHEN s.official_url IS NULL OR TRIM(s.official_url) = ''
                THEN 1 ELSE 0
            END AS missing_url,
            CASE
                WHEN s.state_id IS NULL THEN 1 ELSE 0
            END AS missing_state,
            CASE
                WHEN NOT EXISTS (
                    SELECT 1
                    FROM scholarship_grades AS sg
                    WHERE sg.scholarship_id = s.scholarship_id
                )
                THEN 1 ELSE 0
            END AS missing_grades,
            CASE
                WHEN NOT EXISTS (
                    SELECT 1
                    FROM scholarship_fields AS sf
                    WHERE sf.scholarship_id = s.scholarship_id
                )
                THEN 1 ELSE 0
            END AS missing_fields
        FROM scholarships AS s
        JOIN providers AS p ON p.provider_id = s.provider_id
        WHERE s.status = 'Active'
        HAVING missing_url = 1
            OR missing_state = 1
            OR missing_grades = 1
            OR missing_fields = 1
        ORDER BY s.scholarship_name ASC
    ";

    return $pdo->query($sql)->fetchAll(PDO::FETCH_ASSOC);
}
/**
 * Find possible duplicates for review.
 *
 *
 */
function find_possible_duplicates(PDO $pdo): array
{
    $sql = "
        SELECT
            a.scholarship_id AS first_id,
            a.scholarship_name AS first_name,
            a.official_url AS first_url,
            b.scholarship_id AS second_id,
            b.scholarship_name AS second_name,
            b.official_url AS second_url,
            p.provider_name
        FROM scholarships AS a
        JOIN scholarships AS b
          ON a.provider_id = b.provider_id
         AND a.scholarship_id < b.scholarship_id
        JOIN providers AS p ON p.provider_id = a.provider_id
        WHERE a.status = 'Active'
          AND b.status = 'Active'
          AND a.normalized_url <> b.normalized_url
        ORDER BY p.provider_name, a.scholarship_name
    ";

    $pairs = $pdo->query($sql)->fetchAll(PDO::FETCH_ASSOC);
    $duplicates = [];

    foreach ($pairs as $pair) {
        $firstName = mb_strtolower(trim($pair['first_name']), 'UTF-8');
        $secondName = mb_strtolower(trim($pair['second_name']), 'UTF-8');

        similar_text($firstName, $secondName, $similarity);

        if ($similarity >= 85) {
            $pair['similarity'] = round($similarity, 1);
            $duplicates[] = $pair;
        }
    }

    return $duplicates;
}