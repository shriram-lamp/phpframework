<?php

/**
 * Controller – Base controller class
 *
 * All application controllers should extend this class. It provides
 * convenience methods for sending responses, rendering views, redirecting,
 * and validating request input.
 *
 * Usage:
 *   class UserController extends Controller
 *   {
 *       public function index(Request $request): void
 *       {
 *           $users = User::all();
 *           $this->json($users);
 *       }
 *   }
 */

declare(strict_types=1);

namespace Core;

/**
 * Class Controller
 */
abstract class Controller
{
    // ── Response Helpers ──────────────────────────────────────────────────────

    /**
     * Send a JSON response.
     *
     * @param  mixed $data       Payload to encode.
     * @param  int   $statusCode HTTP status code.
     * @return never
     */
    protected function json(mixed $data, int $statusCode = 200): never
    {
        Response::json($data, $statusCode);
    }

    /**
     * Send a standard success response envelope.
     *
     * @param  mixed  $data
     * @param  string $message
     * @param  int    $status
     * @return never
     */
    protected function success(mixed $data = null, string $message = 'OK', int $status = 200): never
    {
        Response::success($data, $message, $status);
    }

    /**
     * Send a standard error response envelope.
     *
     * @param  string $message
     * @param  int    $status
     * @param  mixed  $errors
     * @return never
     */
    protected function error(string $message = 'Bad Request', int $status = 400, mixed $errors = null): never
    {
        Response::error($message, $status, $errors);
    }

    /**
     * Render an HTML view template.
     *
     * @param  string              $view  View name in dot notation (e.g. 'auth.login').
     * @param  array<string,mixed> $data  Variables passed to the template.
     * @param  int                 $status
     * @return never
     */
    protected function view(string $view, array $data = [], int $status = 200): never
    {
        Response::view($view, $data, $status);
    }

    /**
     * Redirect the client to another URL.
     *
     * @param  string $url
     * @param  int    $status
     * @return never
     */
    protected function redirect(string $url, int $status = 302): never
    {
        Response::redirect($url, $status);
    }

    /**
     * Send a paginated response.
     *
     * @param  array<mixed> $data
     * @param  int          $total
     * @param  int          $page
     * @param  int          $perPage
     * @return never
     */
    protected function paginated(array $data, int $total, int $page, int $perPage): never
    {
        Response::paginated($data, $total, $page, $perPage);
    }

    // ── Validation Helper ─────────────────────────────────────────────────────

    /**
     * Validate input data against rules and abort with 422 if invalid.
     *
     * Returns the validated data array on success.
     *
     * @param  array<string,mixed>  $data   Input to validate (e.g. $request->all()).
     * @param  array<string,string> $rules  Rule set (field => 'required|email|min:8').
     * @param  array<string,string> $labels Optional field labels for error messages.
     * @return array<string,mixed> Validated fields.
     */
    protected function validate(array $data, array $rules, array $labels = []): array
    {
        $validator = new Validator($data, $rules, $labels);

        if ($validator->fails()) {
            Response::validationError($validator->errors());
        }

        return $validator->validated();
    }
}
