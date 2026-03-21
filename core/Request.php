<?php

/**
 * Request – HTTP Request abstraction
 *
 * Wraps the PHP superglobals ($_GET, $_POST, $_FILES, $_SERVER, $_COOKIE)
 * and provides a clean API for reading request data, headers, uploaded
 * files, and the current route parameters.
 *
 * Usage:
 *   $request = new Request();
 *   $name    = $request->input('name');
 *   $token   = $request->bearerToken();
 *   $file    = $request->file('avatar');
 */

declare(strict_types=1);

namespace Core;

/**
 * Class Request
 */
class Request
{
    /** @var array<string,mixed> Merged GET + POST + JSON body data. */
    private array $data = [];

    /** @var array<string,mixed> Route parameters resolved by the Router. */
    private array $routeParams = [];

    /**
     * Initialise the request by merging all input sources.
     */
    public function __construct()
    {
        // Start with query-string parameters
        $this->data = $_GET;

        // Add POST fields (form body)
        $this->data = array_merge($this->data, $_POST);

        // If Content-Type is application/json, decode and merge the raw body
        $contentType = $_SERVER['CONTENT_TYPE'] ?? '';
        if (str_contains($contentType, 'application/json')) {
            $json = json_decode(file_get_contents('php://input'), true);
            if (is_array($json)) {
                $this->data = array_merge($this->data, $json);
            }
        }
    }

    // ── Input Accessors ───────────────────────────────────────────────────────

    /**
     * Get any input value (GET, POST, or JSON body).
     *
     * @param  string $key     Input field name.
     * @param  mixed  $default Fallback when the key is absent.
     * @return mixed
     */
    public function input(string $key, mixed $default = null): mixed
    {
        return $this->data[$key] ?? $default;
    }

    /**
     * Retrieve a query-string (?key=value) parameter.
     *
     * @param  string $key
     * @param  mixed  $default
     * @return mixed
     */
    public function get(string $key, mixed $default = null): mixed
    {
        return $_GET[$key] ?? $default;
    }

    /**
     * Retrieve a POST field value.
     *
     * @param  string $key
     * @param  mixed  $default
     * @return mixed
     */
    public function post(string $key, mixed $default = null): mixed
    {
        return $_POST[$key] ?? $default;
    }

    /**
     * Return all input data as an associative array.
     *
     * @return array<string,mixed>
     */
    public function all(): array
    {
        return $this->data;
    }

    /**
     * Return only the listed keys from input.
     *
     * @param  array<string> $keys
     * @return array<string,mixed>
     */
    public function only(array $keys): array
    {
        return array_intersect_key($this->data, array_flip($keys));
    }

    /**
     * Return all input except the listed keys.
     *
     * @param  array<string> $keys
     * @return array<string,mixed>
     */
    public function except(array $keys): array
    {
        return array_diff_key($this->data, array_flip($keys));
    }

    /**
     * Check whether an input key exists (even if its value is null).
     *
     * @param  string $key
     * @return bool
     */
    public function has(string $key): bool
    {
        return array_key_exists($key, $this->data);
    }

    // ── File Uploads ──────────────────────────────────────────────────────────

    /**
     * Retrieve an uploaded file from $_FILES.
     *
     * Returns null if no file was uploaded under the given field name,
     * or if there was an upload error.
     *
     * @param  string $key Form field name.
     * @return array<string,mixed>|null  $_FILES entry or null.
     */
    public function file(string $key): ?array
    {
        $file = $_FILES[$key] ?? null;
        if ($file === null || $file['error'] !== UPLOAD_ERR_OK) {
            return null;
        }
        return $file;
    }

    /**
     * Check whether a file was uploaded under the given field name.
     *
     * @param  string $key
     * @return bool
     */
    public function hasFile(string $key): bool
    {
        return isset($_FILES[$key]) && $_FILES[$key]['error'] === UPLOAD_ERR_OK;
    }

    // ── HTTP Headers & Server ─────────────────────────────────────────────────

    /**
     * Retrieve an HTTP request header by name (case-insensitive).
     *
     * @param  string $name    Header name (e.g. 'Content-Type').
     * @param  string $default
     * @return string
     */
    public function header(string $name, string $default = ''): string
    {
        // PHP exposes headers as HTTP_* entries in $_SERVER
        $key = 'HTTP_' . strtoupper(str_replace('-', '_', $name));
        return $_SERVER[$key] ?? $default;
    }

    /**
     * Extract the Bearer token from the Authorization header.
     *
     * Returns null when the header is absent or does not start with "Bearer ".
     *
     * @return string|null
     */
    public function bearerToken(): ?string
    {
        $authorization = $this->header('Authorization')
            ?: ($_SERVER['HTTP_AUTHORIZATION'] ?? '')
            ?: ($_SERVER['REDIRECT_HTTP_AUTHORIZATION'] ?? '');

        if (str_starts_with($authorization, 'Bearer ')) {
            return substr($authorization, 7);
        }
        return null;
    }

    // ── HTTP Method & URI ─────────────────────────────────────────────────────

    /**
     * Return the HTTP method (always uppercase), honouring _method overrides
     * sent in HTML forms via a hidden input field.
     *
     * @return string e.g. 'GET', 'POST', 'PUT', 'DELETE'
     */
    public function method(): string
    {
        $method = strtoupper($_SERVER['REQUEST_METHOD'] ?? 'GET');

        // Allow PUT / DELETE / PATCH from HTML forms via _method
        if ($method === 'POST' && isset($this->data['_method'])) {
            $method = strtoupper($this->data['_method']);
        }

        return $method;
    }

    /**
     * Return the request URI path (without query string).
     *
     * @return string e.g. '/api/users/42'
     */
    public function path(): string
    {
        $uri = $_SERVER['REQUEST_URI'] ?? '/';
        // Strip query string
        $pos = strpos($uri, '?');
        return $pos !== false ? substr($uri, 0, $pos) : $uri;
    }

    /**
     * Check whether the request was made via XMLHttpRequest (AJAX).
     *
     * @return bool
     */
    public function isAjax(): bool
    {
        return strtolower($this->header('X-Requested-With')) === 'xmlhttprequest';
    }

    /**
     * Check whether the request expects a JSON response
     * (Accept: application/json).
     *
     * @return bool
     */
    public function wantsJson(): bool
    {
        return str_contains($this->header('Accept'), 'application/json');
    }

    // ── Route Parameters ──────────────────────────────────────────────────────

    /**
     * Set route parameters parsed by the Router (e.g. {id}, {slug}).
     *
     * @param  array<string,string> $params
     * @return void
     */
    public function setRouteParams(array $params): void
    {
        $this->routeParams = $params;
    }

    /**
     * Retrieve a single route parameter.
     *
     * @param  string $key
     * @param  mixed  $default
     * @return mixed
     */
    public function param(string $key, mixed $default = null): mixed
    {
        return $this->routeParams[$key] ?? $default;
    }

    /**
     * Return all route parameters.
     *
     * @return array<string,string>
     */
    public function params(): array
    {
        return $this->routeParams;
    }

    // ── IP Address ────────────────────────────────────────────────────────────

    /**
     * Return the client's IP address.
     *
     * Checks common proxy headers in priority order.
     *
     * @return string
     */
    public function ip(): string
    {
        foreach (['HTTP_CLIENT_IP', 'HTTP_X_FORWARDED_FOR', 'REMOTE_ADDR'] as $key) {
            if (!empty($_SERVER[$key])) {
                return explode(',', $_SERVER[$key])[0];
            }
        }
        return '0.0.0.0';
    }
}
