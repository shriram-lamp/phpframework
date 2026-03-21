<?php

/**
 * JWT – JSON Web Token Utility
 *
 * Pure-PHP implementation of JWT generation and verification using
 * the HS256 (HMAC-SHA256) algorithm. No external libraries required.
 *
 * Usage:
 *   $token   = JWT::generate(['user_id' => 42, 'role' => 'admin']);
 *   $payload = JWT::verify($token);   // returns payload array or null on failure
 *   $payload = JWT::decode($token);   // decode without verifying (use carefully)
 */

declare(strict_types=1);

namespace Core;

/**
 * Class JWT
 *
 * Handles JWT token generation, verification, and decoding.
 */
class JWT
{
    // ── Public API ────────────────────────────────────────────────────────────

    /**
     * Generate a signed JWT token.
     *
     * The following standard claims are automatically added if not present:
     *   iat – issued-at timestamp
     *   exp – expiry timestamp (iat + ttl from config)
     *
     * @param  array<string,mixed> $payload  Custom claims to embed in the token.
     * @param  int|null            $ttl      Override token lifetime (seconds).
     *                                       Defaults to jwt.ttl from config.
     * @return string Signed JWT token string.
     */
    public static function generate(array $payload, ?int $ttl = null): string
    {
        $secret = self::secret();
        $now    = time();
        $ttl    = $ttl ?? (int) config('jwt.ttl', 3600);

        // Merge standard claims; custom payload takes priority
        $payload = array_merge([
            'iat' => $now,
            'exp' => $now + $ttl,
        ], $payload);

        $header    = self::base64UrlEncode(json_encode(['alg' => 'HS256', 'typ' => 'JWT']));
        $body      = self::base64UrlEncode(json_encode($payload));
        $signature = self::sign("{$header}.{$body}", $secret);

        return "{$header}.{$body}.{$signature}";
    }

    /**
     * Verify a JWT token and return its payload.
     *
     * Returns null if the token is malformed, the signature is invalid,
     * or the token has expired.
     *
     * @param  string $token Raw JWT string.
     * @return array<string,mixed>|null Decoded payload or null on failure.
     */
    public static function verify(string $token): ?array
    {
        $parts = explode('.', $token);
        if (count($parts) !== 3) {
            return null;
        }

        [$header, $body, $signature] = $parts;

        // Re-compute the expected signature and compare
        $expected = self::sign("{$header}.{$body}", self::secret());
        if (!hash_equals($expected, $signature)) {
            return null;
        }

        $payload = json_decode(self::base64UrlDecode($body), true);
        if (!is_array($payload)) {
            return null;
        }

        // Check token expiry
        if (isset($payload['exp']) && $payload['exp'] < time()) {
            return null;
        }

        return $payload;
    }

    /**
     * Decode a JWT token without verifying the signature.
     *
     * ⚠ Only use this when you trust the token source (e.g. reading
     *   the tenant_id from an already-verified token).
     *
     * @param  string $token Raw JWT string.
     * @return array<string,mixed>|null Decoded payload or null on failure.
     */
    public static function decode(string $token): ?array
    {
        $parts = explode('.', $token);
        if (count($parts) !== 3) {
            return null;
        }

        $payload = json_decode(self::base64UrlDecode($parts[1]), true);
        return is_array($payload) ? $payload : null;
    }

    // ── Private Helpers ───────────────────────────────────────────────────────

    /**
     * Compute the HMAC-SHA256 signature for the given data.
     *
     * @param  string $data   The header.payload string to sign.
     * @param  string $secret The signing secret.
     * @return string Base64Url-encoded HMAC digest.
     */
    private static function sign(string $data, string $secret): string
    {
        return self::base64UrlEncode(hash_hmac('sha256', $data, $secret, true));
    }

    /**
     * Base64Url encode a string (RFC 4648 §5 – URL-safe, no padding).
     *
     * @param  string $data Raw data to encode.
     * @return string
     */
    private static function base64UrlEncode(string $data): string
    {
        return rtrim(strtr(base64_encode($data), '+/', '-_'), '=');
    }

    /**
     * Base64Url decode a string.
     *
     * @param  string $data Base64Url-encoded string.
     * @return string Decoded raw string.
     */
    private static function base64UrlDecode(string $data): string
    {
        // Re-add removed padding characters
        $padding = strlen($data) % 4;
        if ($padding !== 0) {
            $data .= str_repeat('=', 4 - $padding);
        }
        return base64_decode(strtr($data, '-_', '+/'));
    }

    /**
     * Retrieve the JWT signing secret from config.
     *
     * @throws \RuntimeException When the secret is empty.
     * @return string
     */
    private static function secret(): string
    {
        $secret = (string) config('jwt.secret', '');
        if ($secret === '') {
            throw new \RuntimeException(
                'JWT secret is not configured. Set JWT_SECRET in your .env file.'
            );
        }
        return $secret;
    }
}
