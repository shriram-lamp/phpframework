<?php

/**
 * TenantMiddleware – Resolve and inject the current tenant context
 *
 * Calls TenantManager::resolveFromRequest() to detect the tenant from either
 * the JWT token's tenant_id claim or the subdomain of the Host header.
 *
 * This middleware should be applied to routes that serve multi-tenant resources.
 * After it runs, TenantManager::getTenantId() returns the resolved tenant ID,
 * and all tenant-scoped Model queries automatically add the WHERE tenant_id clause.
 *
 * Usage:
 *   $router->group(['prefix' => '/api', 'middleware' => ['auth', 'tenant']], function($r) {
 *       $r->resource('/posts', 'App\Controllers\PostController');
 *   });
 */

declare(strict_types=1);

namespace App\Middleware;

use Core\Request;
use Core\TenantManager;

/**
 * Class TenantMiddleware
 */
class TenantMiddleware
{
    /**
     * Resolve the current tenant and continue the middleware chain.
     *
     * @param  Request  $request The current HTTP request.
     * @param  callable $next    The next middleware or route action.
     * @return void
     */
    public function handle(Request $request, callable $next): void
    {
        // Resolve tenant from JWT payload or subdomain
        TenantManager::resolveFromRequest($request);

        // Continue – tenant context is now available globally for this request
        $next($request);
    }
}
