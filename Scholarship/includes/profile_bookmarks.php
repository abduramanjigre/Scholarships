<?php
require_once __DIR__ . '/student_profiles.php';

const APPLICATION_STATUSES = ['Interested', 'In Progress', 'Submitted', 'Awarded', 'Not Awarded'];

function bookmark_profiles(PDO $pdo): array
{
    return in_array(current_user_role(), ['Student', 'Parent'], true)
        ? get_owned_student_profiles($pdo, current_user_id())
        : [];
}
