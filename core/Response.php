<?php

/**
 * Response – HTTP Response builder
 *
 * Provides a fluent API for building and sending HTTP responses including
 * JSON API responses, HTML view renders, and redirects.
 *
 * All API responses follow a consistent envelope:
 *   {
 *     "success": true|false,
 *     "data":    <payload>,
 *     "message": "<string>",
 *     "errors":  <validation errors|null>
 *   }
 *
 * Usage:
 *   Response::json(['id' => 1], 201);
 *   Response::success($data, 'Created');
 *   Response::error('Not found', 404);
 *   Response::view('welcome', ['name' => 'World']);
 *   Response::redirect('/login');
 */

declare(strict_types=1);

namespace Core;

/**
 * Class Response
 */
class Response
{
    /** @var int HTTP status code. */
    private int $statusCode = 200;

    /** @var array<string,string> HTTP headers to send. */
    private array $headers = [];

    // ── Static Factory Helpers ────────────────────────────────────────────────

    /**
     * Send a raw JSON response and terminate execution.
     *
     * @param  mixed $data       Payload to JSON-encode.
     * @param  int   $statusCode HTTP status code.
     * @return never
     */
    public static function json(mixed $data, int $statusCode = 200): never
    {
        http_response_code($statusCode);
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode($data, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT);
        exit;
    }

    /**
     * Send a standard success envelope.
     *
     * @param  mixed  $data    Response payload.
     * @param  string $message Human-readable success message.
     * @param  int    $status  HTTP status code (default 200).
     * @return never
     */
    public static function success(mixed $data = null, string $message = 'OK', int $status = 200): never
    {
        self::json([
            'success' => true,
            'data'    => $data,
            'message' => $message,
            'errors'  => null,
        ], $status);
    }

    /**
     * Send a standard error envelope.
     *
     * @param  string      $message Human-readable error description.
     * @param  int         $status  HTTP status code (default 400).
     * @param  mixed       $errors  Detailed validation errors or null.
     * @return never
     */
    public static function error(string $message = 'Bad Request', int $status = 400, mixed $errors = null): never
    {
        self::json([
            'success' => false,
            'data'    => null,
            'message' => $message,
            'errors'  => $errors,
        ], $status);
    }

    /**
     * Send a 201 Created success response.
     *
     * @param  mixed  $data
     * @param  string $message
     * @return never
     */
    public static function created(mixed $data = null, string $message = 'Created'): never
    {
        self::success($data, $message, 201);
    }

    /**
     * Send a 204 No Content response.
     *
     * @return never
     */
    public static function noContent(): never
    {
        http_response_code(204);
        exit;
    }

    /**
     * Send a 401 Unauthorized response.
     *
     * @param  string $message
     * @return never
     */
    public static function unauthorized(string $message = 'Unauthorized'): never
    {
        self::error($message, 401);
    }

    /**
     * Send a 403 Forbidden response.
     *
     * @param  string $message
     * @return never
     */
    public static function forbidden(string $message = 'Forbidden'): never
    {
        self::error($message, 403);
    }

    /**
     * Send a 404 Not Found response.
     *
     * @param  string $message
     * @return never
     */
    public static function notFound(string $message = 'Not Found'): never
    {
        self::error($message, 404);
    }

    /**
     * Send a 422 Unprocessable Entity (validation failure) response.
     *
     * @param  array<string,array<string>> $errors  Field-level errors.
     * @param  string                      $message
     * @return never
     */
    public static function validationError(array $errors, string $message = 'Validation failed'): never
    {
        self::error($message, 422, $errors);
    }

    /**
     * Render a PHP view template and send it as an HTML response.
     *
     * The template file must exist at resources/views/{$view}.php.
     * Data is extracted into local variables available inside the template.
     *
     * @param  string              $view   View name using dot notation (e.g. 'auth.login').
     * @param  array<string,mixed> $data   Variables to pass to the view.
     * @param  int                 $status HTTP status code.
     * @return never
     */
    public static function view(string $view, array $data = [], int $status = 200): never
    {
        $viewPath = str_replace('.', DIRECTORY_SEPARATOR, $view);
        $file     = base_path("resources/views/{$viewPath}.php");

        if (!file_exists($file)) {
            self::error("View [{$view}] not found.", 500);
        }

        http_response_code($status);
        header('Content-Type: text/html; charset=utf-8');

        // Make $data keys available as variables inside the template
        extract($data, EXTR_SKIP);

        require $file;
        exit;
    }

    /**
     * Redirect the client to another URL.
     *
     * @param  string $url     Destination URL.
     * @param  int    $status  Redirect status code (301 | 302 | 307 | 308).
     * @return never
     */
    public static function redirect(string $url, int $status = 302): never
    {
        http_response_code($status);
        header("Location: {$url}");
        exit;
    }

    /**
     * Send a file download response.
     *
     * @param  string $filePath Absolute path to the file on disk.
     * @param  string $filename Suggested filename for the browser.
     * @return never
     */
    public static function download(string $filePath, string $filename = ''): never
    {
        if (!file_exists($filePath)) {
            self::notFound('File not found.');
        }

        $filename = $filename ?: basename($filePath);
        $mimeType = mime_content_type($filePath) ?: 'application/octet-stream';

        header("Content-Type: {$mimeType}");
        header("Content-Disposition: attachment; filename=\"{$filename}\"");
        header('Content-Length: ' . filesize($filePath));
        readfile($filePath);
        exit;
    }

    /**
     * Return a paginated response envelope.
     *
     * @param  array<mixed> $data     Current page items.
     * @param  int          $total    Total records across all pages.
     * @param  int          $page     Current page number (1-based).
     * @param  int          $perPage  Items per page.
     * @return never
     */
    public static function paginated(array $data, int $total, int $page, int $perPage): never
    {
        $lastPage = (int) ceil($total / max(1, $perPage));

        self::json([
            'success' => true,
            'data'    => $data,
            'message' => 'OK',
            'errors'  => null,
            'meta'    => [
                'total'        => $total,
                'per_page'     => $perPage,
                'current_page' => $page,
                'last_page'    => $lastPage,
                'from'         => ($page - 1) * $perPage + 1,
                'to'           => min($page * $perPage, $total),
            ],
        ]);
    }
}
