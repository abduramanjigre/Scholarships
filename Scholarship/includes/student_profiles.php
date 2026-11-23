<?php

declare(strict_types=1);

/**
 * Find student profiles owned by a user.
 *
 * The calling page must obtain $userId from the authenticated session,
 * not from a URL or form field.
 */
function get_owned_student_profiles(PDO $pdo, int $userId): array
{
    $statement = $pdo->prepare(
        'SELECT profile_id, student_name, state_id, grade_level_id, gpa
         FROM student_profiles
         WHERE owner_user_id = ?
         ORDER BY profile_id'
    );

    $statement->execute([$userId]);

    return $statement->fetchAll(PDO::FETCH_ASSOC);
}

/**
 * Find interests for a profile, only if the user owns that profile.
 */
function get_owned_profile_interests(
    PDO $pdo,
    int $userId,
    int $profileId
): array {
    $statement = $pdo->prepare(
        'SELECT pi.field_id
         FROM profile_interests AS pi
         JOIN student_profiles AS sp ON sp.profile_id = pi.profile_id
         WHERE sp.owner_user_id = ? AND sp.profile_id = ?
         ORDER BY pi.field_id'
    );

    $statement->execute([$userId, $profileId]);

    return array_map('intval', $statement->fetchAll(PDO::FETCH_COLUMN));
}