<?php
/**
 * Single place that reads includes/config.php (NFR-06: no copy-pasted config code).
 * The file is read once per request and cached.
 */
function app_config(): array
{
    static $config = null;

    if ($config === null) {
        $file = __DIR__ . '/config.php';
        if (!is_file($file)) {
            http_response_code(500);
            exit('Configuration is missing. Copy includes/config.example.php to includes/config.php and update the settings.');
        }
        $config = require $file;
    }

    return $config;
}

function is_dev_mode(): bool
{
    return !empty(app_config()['dev_mode']);
}
