<?php

/**
 * PHPFramework – Front Controller
 *
 * All HTTP requests are routed through this single entry point.
 * The .htaccess rewrites every request here so the Router can
 * dispatch it to the correct Controller action.
 */

declare(strict_types=1);

// ── 1. Define the application base path ──────────────────────────────────────
define('BASE_PATH', dirname(__DIR__));

// ── 2. Composer PSR-4 autoloader ─────────────────────────────────────────────
$autoloader = BASE_PATH . '/vendor/autoload.php';
if (file_exists($autoloader)) {
    require $autoloader;
} else {
    // Minimal fallback autoloader when Composer has not been run yet
    spl_autoload_register(function (string $class): void {
        // Convert namespace separator to directory separator
        $file = BASE_PATH . '/' . str_replace('\\', '/', $class) . '.php';
        if (file_exists($file)) {
            require $file;
        }
    });
    // Load standalone helpers (not a class, so autoload won't catch it)
    require BASE_PATH . '/core/helpers.php';
}

// ── 3. Load environment variables from .env ───────────────────────────────────
$envFile = BASE_PATH . '/.env';
if (file_exists($envFile)) {
    $lines = file($envFile, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
    foreach ($lines as $line) {
        // Skip comment lines
        if (str_starts_with(trim($line), '#')) {
            continue;
        }
        if (str_contains($line, '=')) {
            [$name, $value] = explode('=', $line, 2);
            $name  = trim($name);
            $value = trim($value);
            // Strip surrounding quotes if present
            if (
                (str_starts_with($value, '"') && str_ends_with($value, '"')) ||
                (str_starts_with($value, "'") && str_ends_with($value, "'"))
            ) {
                $value = substr($value, 1, -1);
            }
            if (!array_key_exists($name, $_SERVER) && !array_key_exists($name, $_ENV)) {
                putenv("$name=$value");
                $_ENV[$name]    = $value;
                $_SERVER[$name] = $value;
            }
        }
    }
}

// ── 4. Set error reporting based on APP_DEBUG ─────────────────────────────────
if (filter_var(env('APP_DEBUG', false), FILTER_VALIDATE_BOOLEAN)) {
    error_reporting(E_ALL);
    ini_set('display_errors', '1');
} else {
    error_reporting(0);
    ini_set('display_errors', '0');
}

// ── 5. Set default timezone ───────────────────────────────────────────────────
date_default_timezone_set(env('APP_TIMEZONE', 'UTC'));

// ── 6. Bootstrap the Router and load application routes ──────────────────────
use Core\Router;
use Core\Request;
use Core\ApiGenerator;

$router  = new Router();
$request = new Request();

// Load manually defined application routes (if the file exists)
$routesFile = BASE_PATH . '/app/routes.php';
if (file_exists($routesFile)) {
    require $routesFile;
}

// Auto-register API routes generated from *.schema.json files
$apiGen = new ApiGenerator($router);
$apiGen->registerRoutesFromSchemas(BASE_PATH . '/schemas');

// ── 7. Dispatch the incoming request ─────────────────────────────────────────
$router->dispatch($request);
