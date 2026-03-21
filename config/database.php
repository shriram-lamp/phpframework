<?php

/**
 * Database Configuration
 *
 * PDO connection settings. The framework currently supports MySQL/MariaDB.
 * All sensitive values should be stored in the .env file.
 */

return [
    // Which connection key (from 'connections' below) to use by default
    'default' => env('DB_CONNECTION', 'mysql'),

    'connections' => [
        'mysql' => [
            'driver'    => 'mysql',
            'host'      => env('DB_HOST', '127.0.0.1'),
            'port'      => (int) env('DB_PORT', 3306),
            'database'  => env('DB_DATABASE', 'phpframework'),
            'username'  => env('DB_USERNAME', 'root'),
            'password'  => env('DB_PASSWORD', ''),
            'charset'   => 'utf8mb4',
            // Case-insensitive, accent-insensitive collation (recommended for MySQL 8+)
            'collation' => 'utf8mb4_unicode_ci',
            // PDO options applied when the connection is created
            'options'   => [
                PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES   => false,
            ],
        ],
    ],
];
