<?php

/**
 * Application Configuration
 *
 * Core application settings. Values are read from environment variables
 * (via the env() helper) so they can differ between environments without
 * touching source code.
 */

return [
    // Human-readable application name used in views and emails
    'name' => env('APP_NAME', 'PHPFramework'),

    // Current environment: local | staging | production
    'env' => env('APP_ENV', 'production'),

    // Enable verbose error output and stack traces (never true in production)
    'debug' => filter_var(env('APP_DEBUG', false), FILTER_VALIDATE_BOOLEAN),

    // Canonical application URL (no trailing slash)
    'url' => env('APP_URL', 'http://localhost'),

    // Default timezone for PHP date/time functions
    'timezone' => env('APP_TIMEZONE', 'UTC'),

    // 32-character random key used for encryption (prefix "base64:" for base64 values)
    'key' => env('APP_KEY', ''),

    // Absolute path to the directory containing *.schema.json files
    'schema_path' => base_path('schemas'),

    // Absolute path to the directory where migration files are stored
    'migration_path' => base_path('migrations'),

    // Default pagination page size
    'per_page' => (int) env('APP_PER_PAGE', 15),
];
