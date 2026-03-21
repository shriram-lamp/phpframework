<?php

/**
 * TenantManager – Multi-tenancy support
 *
 * Resolves the current tenant from:
 *   1. The JWT payload (tenant_id claim)
 *   2. The subdomain of the request host
 *
 * Once resolved, the tenant ID is stored in memory for the duration of
 * the request. Model::newQuery() calls this to inject the tenant_id WHERE
 * clause automatically.
 *
 * Usage:
 *   TenantManager::resolveFromRequest($request);
 *   $tenantId = TenantManager::getTenantId();
 *   $path     = TenantManager::storagePath('uploads');
 */

declare(strict_types=1);

namespace Core;

/**
 * Class TenantManager
 */
class TenantManager
{
    /** @var int|null The resolved tenant ID for the current request. */
    private static ?int $tenantId = null;

    /** @var array<string,mixed>|null Full tenant record from the database. */
    private static ?array $tenant = null;

    // ── Resolution ────────────────────────────────────────────────────────────

    /**
     * Resolve the current tenant from the request.
     *
     * Tries JWT payload first, then subdomain-based lookup.
     * Call this once per request (e.g. in TenantMiddleware).
     *
     * @param  Request $request
     * @return void
     */
    public static function resolveFromRequest(Request $request): void
    {
        // 1. Try JWT payload
        $payload = Auth::payload($request);
        if ($payload !== null && isset($payload['tenant_id'])) {
            self::$tenantId = (int) $payload['tenant_id'];
            return;
        }

        // 2. Try subdomain
        $host = $_SERVER['HTTP_HOST'] ?? '';
        self::resolveFromHost($host);
    }

    /**
     * Resolve tenant from the HTTP Host header by treating the first
     * subdomain segment as a tenant identifier.
     *
     * Example: "acme.example.com" → looks up tenant with slug = 'acme'.
     *
     * @param  string $host
     * @return void
     */
    public static function resolveFromHost(string $host): void
    {
        // Strip port if present
        $host = explode(':', $host)[0];
        $parts = explode('.', $host);

        // A subdomain exists when there are at least 3 parts (sub.domain.tld)
        if (count($parts) < 3) {
            return;
        }

        $slug = $parts[0];

        // Look up the tenant record in the tenants table (if it exists)
        try {
            $db     = Database::getInstance();
            $tenant = $db->table('tenants')
                ->where('slug', $slug)
                ->where('active', 1)
                ->first();

            if ($tenant !== null) {
                self::$tenantId = (int) $tenant['id'];
                self::$tenant   = $tenant;
            }
        } catch (\Throwable) {
            // tenants table may not exist in single-tenant installations
        }
    }

    // ── Accessors ─────────────────────────────────────────────────────────────

    /**
     * Get the resolved tenant ID, or null in single-tenant mode.
     *
     * @return int|null
     */
    public static function getTenantId(): ?int
    {
        return self::$tenantId;
    }

    /**
     * Set the tenant ID explicitly (useful in CLI commands and tests).
     *
     * @param  int|null $tenantId
     * @return void
     */
    public static function setTenantId(?int $tenantId): void
    {
        self::$tenantId = $tenantId;
    }

    /**
     * Get the full tenant record array, or null if not loaded.
     *
     * @return array<string,mixed>|null
     */
    public static function getTenant(): ?array
    {
        return self::$tenant;
    }

    /**
     * Check whether a tenant has been resolved for the current request.
     *
     * @return bool
     */
    public static function hasTenant(): bool
    {
        return self::$tenantId !== null;
    }

    // ── Path Helpers ──────────────────────────────────────────────────────────

    /**
     * Return the tenant-specific storage path.
     *
     * Files are isolated per tenant under storage/{subDir}/{tenantId}/
     *
     * @param  string $subDir  Sub-directory inside storage/ (e.g. 'uploads').
     * @return string Absolute path.
     */
    public static function storagePath(string $subDir = 'uploads'): string
    {
        $base = storage_path($subDir);

        if (self::$tenantId !== null) {
            $base .= DIRECTORY_SEPARATOR . self::$tenantId;
        }

        // Ensure the directory exists
        if (!is_dir($base)) {
            mkdir($base, 0755, true);
        }

        return $base;
    }

    /**
     * Reset the resolved tenant (used at the end of CLI commands).
     *
     * @return void
     */
    public static function reset(): void
    {
        self::$tenantId = null;
        self::$tenant   = null;
    }
}
