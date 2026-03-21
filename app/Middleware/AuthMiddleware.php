<?php

/**
 * AuthMiddleware – JWT Bearer token authentication guard
 *
 * Verifies that every request passing through this middleware carries a
 * valid, non-expired JWT Bearer token in the Authorization header.
 *
 * When the token is missing or invalid the middleware immediately sends a
 * 401 Unauthorized response and halts the chain (does NOT call $next).
 *
 * When the token is valid the user payload is available via Auth::user()
 * and Auth::payload() for the rest of the request lifecycle.
 *
 * Usage (in routes or Router groups):
 *   $router->get('/api/profile', 'UserController@me', ['auth']);
 *
 *   $router->group(['prefix' => '/api', 'middleware' => ['auth']], function($r) {
 *       $r->get('/dashboard', 'DashboardController@index');
 *   });
 */

declare(strict_types=1);

namespace App\Middleware;

use Core\Auth;
use Core\Request;
use Core\Response;

/**
 * Class AuthMiddleware
 */
class AuthMiddleware
{
    /**
     * Handle the incoming request.
     *
     * Verifies the JWT token. Calls $next($request) only when authentication
     * succeeds; otherwise sends a 401 and stops execution.
     *
     * @param  Request  $request The current HTTP request.
     * @param  callable $next    The next middleware or route action.
     * @return void
     */
    public function handle(Request $request, callable $next): void
    {
        if (!Auth::check($request)) {
            Response::unauthorized('Authentication required. Please provide a valid Bearer token.');
        }

        // Token is valid – continue down the middleware chain
        $next($request);
    }
}
