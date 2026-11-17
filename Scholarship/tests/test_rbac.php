<?php
/**
 * Iteration 7 — RBAC tests
 *
 * These tests will be expanded after Part 1 authentication
 * is integrated and the session role convention is confirmed.
 */

$roles = [
    'Visitor',
    'Student',
    'Parent',
    'Administrator',
    'Super-admin',
];

$allowedRoles = ['Administrator', 'Super-admin'];

function check(string $label, bool $passed): void
{
    echo ($passed ? "[PASS] " : "[FAIL] ") . $label . PHP_EOL;
}

echo "Iteration 7 — RBAC Role Rules" . PHP_EOL;
echo "=============================" . PHP_EOL;

check('Exactly five application roles are defined', count($roles) === 5);

check(
    'Visitor is not an administrative role',
    !in_array('Visitor', $allowedRoles, true)
);

check(
    'Student is not an administrative role',
    !in_array('Student', $allowedRoles, true)
);

check(
    'Parent is not an administrative role',
    !in_array('Parent', $allowedRoles, true)
);

check(
    'Administrator is allowed',
    in_array('Administrator', $allowedRoles, true)
);

check(
    'Super-admin is allowed',
    in_array('Super-admin', $allowedRoles, true)
);

echo PHP_EOL;
echo "These are preliminary role-rule tests, not live login or access-control tests." . PHP_EOL;
