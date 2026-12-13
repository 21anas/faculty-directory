<?php
/**
 * Application configuration.
 * Values can be overridden with environment variables (useful for tests and hosting).
 * Default values match a standard XAMPP installation.
 */
return [
    'app_name' => 'Faculty Directory',
    'db' => [
        'host'     => getenv('DB_HOST') ?: '127.0.0.1',
        'port'     => getenv('DB_PORT') ?: '3306',
        'name'     => getenv('DB_NAME') ?: 'faculty_directory',
        'user'     => getenv('DB_USER') ?: 'root',
        'password' => getenv('DB_PASS') !== false ? getenv('DB_PASS') : '',
    ],
    // Search results per page (resolves TBD-3)
    'page_size' => 10,
];
