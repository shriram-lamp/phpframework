<?php

/**
 * AuthController – Registration, login, token refresh, and profile endpoints
 *
 * Routes (registered in app/routes.php):
 *   POST /api/auth/register → register()
 *   POST /api/auth/login    → login()
 *   POST /api/auth/refresh  → refresh()
 *   GET  /api/auth/me       → me()    [requires auth middleware]
 */

declare(strict_types=1);

namespace App\Controllers;

use Core\Auth;
use Core\Controller;
use Core\Request;
use Core\Response;

/**
 * Class AuthController
 */
class AuthController extends Controller
{
    /**
     * Register a new user account.
     *
     * Expected body (JSON or form-data):
     *   name     – string, required, 2–255 chars
     *   email    – valid email, required, unique
     *   password – string, required, min 8 chars
     *
     * Returns: { success, data: { access_token, refresh_token, user } }
     *
     * @param  Request $request
     * @return void
     */
    public function register(Request $request): void
    {
        // Validate input
        $data = $this->validate($request->all(), [
            'name'     => 'required|min:2|max:255',
            'email'    => 'required|email|unique:users',
            'password' => 'required|min:8',
        ]);

        // Hash password and persist user
        $userId = Auth::register($data);

        // Immediately log the new user in and return tokens
        $result = Auth::attempt($data['email'], $data['password']);

        Response::success($result, 'Registration successful.', 201);
    }

    /**
     * Authenticate a user and issue JWT access + refresh tokens.
     *
     * Expected body:
     *   email    – string, required
     *   password – string, required
     *
     * Returns: { success, data: { access_token, refresh_token, user } }
     *
     * @param  Request $request
     * @return void
     */
    public function login(Request $request): void
    {
        $data = $this->validate($request->all(), [
            'email'    => 'required|email',
            'password' => 'required',
        ]);

        $result = Auth::attempt($data['email'], $data['password']);

        if ($result === null) {
            Response::error('Invalid email or password.', 401);
        }

        Response::success($result, 'Login successful.');
    }

    /**
     * Refresh an expired access token using a valid refresh token.
     *
     * Expected body:
     *   refresh_token – string, required
     *
     * Returns: { success, data: { access_token } }
     *
     * @param  Request $request
     * @return void
     */
    public function refresh(Request $request): void
    {
        $data = $this->validate($request->all(), [
            'refresh_token' => 'required',
        ]);

        $accessToken = Auth::refresh($data['refresh_token']);

        if ($accessToken === null) {
            Response::error('Invalid or expired refresh token.', 401);
        }

        Response::success(['access_token' => $accessToken], 'Token refreshed.');
    }

    /**
     * Return the authenticated user's profile.
     *
     * Requires a valid Bearer token (enforced by AuthMiddleware).
     *
     * Returns: { success, data: <user record> }
     *
     * @param  Request $request
     * @return void
     */
    public function me(Request $request): void
    {
        $user = Auth::user($request);

        if ($user === null) {
            Response::unauthorized();
        }

        Response::success($user);
    }
}
