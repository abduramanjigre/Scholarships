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

    // Development mode controls diagnostic database error detail only.
    // Keep disabled in Iteration 7.
    'dev_mode' => false,

    // user_id of the seeded placeholder user (dev@example.com). 1 on a fresh install.
    'dev_user_id' => 1,
];
