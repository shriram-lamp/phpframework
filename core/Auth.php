<?php

/**
 * Auth – Authentication helper
 *
 * Provides JWT-based stateless authentication for both web controllers
 * and API endpoints. Handles registration, login, token refresh, and
 * role/permission checks.
 *
 * Usage:
 *   // Register a new user
 *   $result = Auth::register(['name'=>'Alice','email'=>'a@b.com','password'=>'secret']);
 *
 *   // Login and get tokens
 *   $tokens = Auth::attempt('a@b.com', 'secret');
 *
 *   // Get the authenticated user from a Request
 *   $user = Auth::user($request);
 *
 *   // Check role
 *   if (Auth::hasRole($request, 'admin')) { ... }
 */

declare(strict_types=1);

namespace Core;

/**
 * Class Auth
 */
class Auth
{
    /** @var string  Users table name. */
    private static string $table = 'users';

    // ── Authentication ────────────────────────────────────────────────────────

    /**
     * Attempt to authenticate a user with email and password.
     *
     * Returns an array containing 'access_token' and 'refresh_token' on success,
     * or null when credentials are invalid.
     *
     * @param  string $email
     * @param  string $password Plain-text password.
     * @return array{access_token:string,refresh_token:string,user:array<string,mixed>}|null
     */
    public static function attempt(string $email, string $password): ?array
    {
        $db   = Database::getInstance();
        $user = $db->table(self::$table)
            ->where('email', $email)
            ->whereNull('deleted_at')
            ->first();

        if ($user === null) {
            return null;
        }

        if (!password_verify($password, $user['password'])) {
            return null;
        }

        // Generate tokens carrying the user identity
        $payload = [
            'sub'       => $user['id'],
            'email'     => $user['email'],
            'role_id'   => $user['role_id'] ?? null,
            'tenant_id' => $user['tenant_id'] ?? null,
        ];

        $accessToken  = JWT::generate($payload);
        $refreshToken = JWT::generate($payload, (int) config('jwt.refresh_ttl', 604800));

        // Strip password before returning user data
        unset($user['password']);

        return [
            'access_token'  => $accessToken,
            'refresh_token' => $refreshToken,
            'user'          => $user,
        ];
    }

    /**
     * Register a new user.
     *
     * Hashes the plain-text password before inserting.
     * Returns the newly created user's ID.
     *
     * @param  array<string,mixed> $data Must include: name, email, password.
     * @return int New user ID.
     */
    public static function register(array $data): int
    {
        // Hash the password before storing
        $data['password'] = password_hash($data['password'], PASSWORD_BCRYPT);

        $db = Database::getInstance();

        $now = date('Y-m-d H:i:s');
        $data['created_at'] = $now;
        $data['updated_at'] = $now;

        return $db->table(self::$table)->insert($data);
    }

    // ── Token Resolution ──────────────────────────────────────────────────────

    /**
     * Resolve and return the authenticated user from the request's Bearer token.
     *
     * Returns null if no token is present or the token is invalid/expired.
     *
     * @param  Request $request
     * @return array<string,mixed>|null
     */
    public static function user(Request $request): ?array
    {
        $token   = $request->bearerToken();
        $payload = $token ? JWT::verify($token) : null;

        if ($payload === null || !isset($payload['sub'])) {
            return null;
        }

        $db   = Database::getInstance();
        $user = $db->table(self::$table)
            ->where('id', $payload['sub'])
            ->whereNull('deleted_at')
            ->first();

        if ($user !== null) {
            unset($user['password']);
        }

        return $user;
    }

    /**
     * Decode the JWT payload from the request without a DB lookup.
     *
     * Useful for middleware that just needs the raw claims (tenant_id, role_id)
     * without a full DB round-trip.
     *
     * @param  Request $request
     * @return array<string,mixed>|null  JWT payload or null.
     */
    public static function payload(Request $request): ?array
    {
        $token = $request->bearerToken();
        return $token ? JWT::verify($token) : null;
    }

    // ── Role & Permission Checks ──────────────────────────────────────────────

    /**
     * Check whether the authenticated user has the given role name.
     *
     * @param  Request $request
     * @param  string  $roleName
     * @return bool
     */
    public static function hasRole(Request $request, string $roleName): bool
    {
        $user = self::user($request);
        if ($user === null || empty($user['role_id'])) {
            return false;
        }

        $db   = Database::getInstance();
        $role = $db->table('roles')
            ->where('id', $user['role_id'])
            ->first();

        return $role !== null && $role['name'] === $roleName;
    }

    /**
     * Check whether the authenticated user has a specific permission.
     *
     * Permissions are stored as a JSON array in the roles.permissions column.
     * e.g. ["users.read", "users.write", "posts.delete"]
     *
     * @param  Request $request
     * @param  string  $permission  e.g. 'users.write'
     * @return bool
     */
    public static function can(Request $request, string $permission): bool
    {
        $user = self::user($request);
        if ($user === null || empty($user['role_id'])) {
            return false;
        }

        $db   = Database::getInstance();
        $role = $db->table('roles')
            ->where('id', $user['role_id'])
            ->first();

        if ($role === null || empty($role['permissions'])) {
            return false;
        }

        $permissions = is_string($role['permissions'])
            ? json_decode($role['permissions'], true)
            : $role['permissions'];

        return is_array($permissions) && in_array($permission, $permissions, true);
    }

    /**
     * Check whether the request carries a valid (non-expired) JWT token.
     *
     * Does NOT perform a database lookup — fast and suitable for middleware.
     *
     * @param  Request $request
     * @return bool
     */
    public static function check(Request $request): bool
    {
        $token = $request->bearerToken();
        if ($token === null) {
            return false;
        }
        return JWT::verify($token) !== null;
    }

    /**
     * Refresh an access token using a valid refresh token.
     *
     * Verifies the refresh token, then issues a new short-lived access token.
     * Returns null if the refresh token is invalid or expired.
     *
     * @param  string $refreshToken
     * @return string|null  New access token, or null on failure.
     */
    public static function refresh(string $refreshToken): ?string
    {
        $payload = JWT::verify($refreshToken);
        if ($payload === null || !isset($payload['sub'])) {
            return null;
        }

        // Issue a new access token with the same identity claims
        return JWT::generate(array_only($payload, ['sub', 'email', 'role_id', 'tenant_id']));
    }
}
