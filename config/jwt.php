<?php

/**
 * JWT (JSON Web Token) Configuration
 *
 * Controls how access tokens and refresh tokens are signed and how
 * long they remain valid. The secret MUST be set in .env and must
 * be long, random, and never committed to version control.
 */

return [
    // Secret key used to sign tokens – MUST match JWT_SECRET in .env
    'secret' => env('JWT_SECRET', ''),

    // Access token lifetime in seconds (default: 1 hour)
    'ttl' => (int) env('JWT_TTL', 3600),

    // Refresh token lifetime in seconds (default: 7 days)
    'refresh_ttl' => (int) env('JWT_REFRESH_TTL', 604800),

    // Signing algorithm – only HS256 is currently supported
    'algorithm' => 'HS256',

    // HTTP header from which the Bearer token is read
    'header' => 'Authorization',

    // Prefix expected before the token value in the Authorization header
    'prefix' => 'Bearer',
];
