<?php
/*
 * Copy this file to config.php and edit the values.
 * config.php is listed in .gitignore — never commit real credentials.
 */
return [
    'db_host' => '127.0.0.1',
    'db_port' => '3306',
    'db_name' => 'scholarships',
    'db_user' => 'root',
    'db_pass' => '',

    // Development mode shows the banner and attributes actions to dev_user_id.
    // Turned off in Iteration 7 when real login replaces the stubs.
    'dev_mode' => true,

    // user_id of the seeded placeholder user (dev@example.com). 1 on a fresh install.
    'dev_user_id' => 1,
];
