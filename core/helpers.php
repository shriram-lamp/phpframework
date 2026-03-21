<?php

/**
 * Global Helper Functions
 *
 * Loaded automatically via composer.json's "files" autoload entry.
 * These functions are available everywhere in the application without
 * needing to import a class.
 */

declare(strict_types=1);

// ── Environment & Configuration ───────────────────────────────────────────────

/**
 * Read an environment variable, with an optional default value.
 *
 * @param  string $key     Name of the environment variable.
 * @param  mixed  $default Value returned when the variable is not set.
 * @return mixed
 */
function env(string $key, mixed $default = null): mixed
{
    $value = getenv($key);
    if ($value === false) {
        return $default;
    }
    // Cast common string representations to their native PHP types
    return match (strtolower($value)) {
        'true', '(true)'   => true,
        'false', '(false)' => false,
        'null', '(null)'   => null,
        'empty', '(empty)' => '',
        default            => $value,
    };
}

/**
 * Read a value from a config file.
 *
 * Supports dot-notation, e.g. config('database.connections.mysql.host').
 * Config files live in the config/ directory and return a PHP array.
 *
 * @param  string $key     Dot-delimited config path.
 * @param  mixed  $default Fallback when the key is not found.
 * @return mixed
 */
function config(string $key, mixed $default = null): mixed
{
    static $cache = [];

    [$file, $rest] = array_pad(explode('.', $key, 2), 2, null);

    if (!isset($cache[$file])) {
        $path = BASE_PATH . "/config/{$file}.php";
        $cache[$file] = file_exists($path) ? require $path : [];
    }

    if ($rest === null) {
        return $cache[$file] ?? $default;
    }

    // Walk the nested array using the remaining key segments
    $value = $cache[$file];
    foreach (explode('.', $rest) as $segment) {
        if (!is_array($value) || !array_key_exists($segment, $value)) {
            return $default;
        }
        $value = $value[$segment];
    }
    return $value;
}

// ── Path Helpers ──────────────────────────────────────────────────────────────

/**
 * Return the absolute path to the application root, optionally appending
 * a relative sub-path.
 *
 * @param  string $path Relative sub-path (e.g. 'schemas/user.schema.json').
 * @return string
 */
function base_path(string $path = ''): string
{
    return BASE_PATH . ($path !== '' ? DIRECTORY_SEPARATOR . ltrim($path, '/\\') : '');
}

/**
 * Return the absolute path inside storage/, optionally appending a sub-path.
 *
 * @param  string $path Relative path inside storage/ (e.g. 'uploads/file.png').
 * @return string
 */
function storage_path(string $path = ''): string
{
    return base_path('storage' . ($path !== '' ? '/' . ltrim($path, '/\\') : ''));
}

/**
 * Return the absolute path inside the public/ directory.
 *
 * @param  string $path Relative path inside public/ (e.g. 'css/app.css').
 * @return string
 */
function public_path(string $path = ''): string
{
    return base_path('public' . ($path !== '' ? '/' . ltrim($path, '/\\') : ''));
}

// ── Debugging ─────────────────────────────────────────────────────────────────

/**
 * Dump one or more values and terminate execution (dump-and-die).
 *
 * @param  mixed ...$values Values to inspect.
 * @return never
 */
function dd(mixed ...$values): never
{
    foreach ($values as $value) {
        echo '<pre>';
        var_dump($value);
        echo '</pre>';
    }
    exit(1);
}

// ── String Helpers ────────────────────────────────────────────────────────────

/**
 * Generate a version-4 UUID (random).
 *
 * @return string UUID in the form xxxxxxxx-xxxx-4xxx-yxxx-xxxxxxxxxxxx
 */
function generateUUID(): string
{
    $data = random_bytes(16);

    // Set version to 0100 (4)
    $data[6] = chr((ord($data[6]) & 0x0f) | 0x40);
    // Set bits 6-7 to 10 (variant 1)
    $data[8] = chr((ord($data[8]) & 0x3f) | 0x80);

    return vsprintf('%s%s-%s-%s-%s-%s%s%s', str_split(bin2hex($data), 4));
}

/**
 * Convert a StudlyCase or camelCase string to snake_case.
 *
 * @param  string $value Input string.
 * @return string
 */
function snake_case(string $value): string
{
    $value = preg_replace('/\s+/', '_', $value) ?? $value;
    $value = preg_replace('/(.)(?=[A-Z])/u', '$1_', $value) ?? $value;
    return strtolower($value);
}

/**
 * Convert a string to StudlyCaps (PascalCase).
 *
 * @param  string $value Input string.
 * @return string
 */
function studly_case(string $value): string
{
    return str_replace(' ', '', ucwords(str_replace(['-', '_'], ' ', $value)));
}

/**
 * Convert a StudlyCaps class name to a plural snake_case table name.
 * E.g. "BlogPost" → "blog_posts"
 *
 * @param  string $class Class name.
 * @return string
 */
function class_to_table(string $class): string
{
    return snake_case(basename(str_replace('\\', '/', $class))) . 's';
}

// ── Array Helpers ─────────────────────────────────────────────────────────────

/**
 * Retrieve a value from a nested array using dot notation.
 *
 * @param  array  $array   Source array.
 * @param  string $key     Dot-delimited key path.
 * @param  mixed  $default Value returned when key is missing.
 * @return mixed
 */
function array_get(array $array, string $key, mixed $default = null): mixed
{
    foreach (explode('.', $key) as $segment) {
        if (!is_array($array) || !array_key_exists($segment, $array)) {
            return $default;
        }
        $array = $array[$segment];
    }
    return $array;
}

/**
 * Return only the specified keys from an array.
 *
 * @param  array         $array Input array.
 * @param  array<string> $keys  Keys to keep.
 * @return array
 */
function array_only(array $array, array $keys): array
{
    return array_intersect_key($array, array_flip($keys));
}

/**
 * Return the array without the specified keys.
 *
 * @param  array         $array Input array.
 * @param  array<string> $keys  Keys to remove.
 * @return array
 */
function array_except(array $array, array $keys): array
{
    return array_diff_key($array, array_flip($keys));
}
