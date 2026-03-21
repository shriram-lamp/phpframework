<?php

/**
 * ApiGenerator – Auto-register REST API routes from JSON schemas
 *
 * Reads every *.schema.json file in the schemas/ directory and registers
 * RESTful routes for the endpoints declared in each schema's "apiEndpoints"
 * config block.
 *
 * Public endpoints: no middleware (accessible without a JWT token)
 * Private endpoints: protected by the 'auth' middleware
 *
 * Registered routes:
 *   GET    /api/{module}       → {Module}Controller@index
 *   POST   /api/{module}       → {Module}Controller@store
 *   GET    /api/{module}/{id}  → {Module}Controller@show
 *   PUT    /api/{module}/{id}  → {Module}Controller@update
 *   DELETE /api/{module}/{id}  → {Module}Controller@destroy
 *
 * Usage:
 *   $gen = new ApiGenerator($router);
 *   $gen->registerRoutesFromSchemas(base_path('schemas'));
 */

declare(strict_types=1);

namespace Core;

/**
 * Class ApiGenerator
 */
class ApiGenerator
{
    /** @var Router */
    private Router $router;

    /** @var SchemaManager */
    private SchemaManager $schemaManager;

    /**
     * @param  Router $router The application router instance.
     */
    public function __construct(Router $router)
    {
        $this->router        = $router;
        $this->schemaManager = new SchemaManager();
    }

    /**
     * Load all schemas and register API routes for each.
     *
     * @param  string|null $schemaPath Override schema directory.
     * @return void
     */
    public function registerRoutesFromSchemas(?string $schemaPath = null): void
    {
        if ($schemaPath !== null) {
            $this->schemaManager = new SchemaManager($schemaPath);
        }

        try {
            $schemas = $this->schemaManager->loadAll();
        } catch (\RuntimeException) {
            // If no schemas directory yet, skip silently
            return;
        }

        foreach ($schemas as $schema) {
            $this->registerForSchema($schema);
        }
    }

    /**
     * Register API routes for a single schema definition.
     *
     * @param  array<string,mixed> $schema
     * @return void
     */
    public function registerForSchema(array $schema): void
    {
        $module     = $schema['module'];
        $controller = "App\\Controllers\\{$module}Controller";
        $prefix     = '/api/' . strtolower($module) . 's'; // e.g. /api/users

        $publicEndpoints  = $schema['apiEndpoints']['public']  ?? [];
        $privateEndpoints = $schema['apiEndpoints']['private'] ?? [];

        // All declared endpoints
        $allEndpoints = array_unique(array_merge($publicEndpoints, $privateEndpoints));

        foreach ($allEndpoints as $endpoint) {
            $isPublic   = in_array($endpoint, $publicEndpoints, true);
            $middleware = $isPublic ? [] : ['auth'];

            $this->registerEndpoint($prefix, $controller, $endpoint, $middleware);
        }
    }

    // ── Private Helpers ───────────────────────────────────────────────────────

    /**
     * Register a single REST endpoint on the router.
     *
     * @param  string        $prefix      URI prefix (e.g. '/api/users').
     * @param  string        $controller  FQCN of the controller.
     * @param  string        $endpoint    Endpoint name: index|show|store|update|destroy.
     * @param  array<string> $middleware  Middleware to apply.
     * @return void
     */
    private function registerEndpoint(string $prefix, string $controller, string $endpoint, array $middleware): void
    {
        match ($endpoint) {
            'index'   => $this->router->get($prefix,          "{$controller}@index",   $middleware),
            'show'    => $this->router->get("{$prefix}/{id}",  "{$controller}@show",    $middleware),
            'store'   => $this->router->post($prefix,         "{$controller}@store",   $middleware),
            'update'  => $this->router->put("{$prefix}/{id}",  "{$controller}@update",  $middleware),
            'destroy' => $this->router->delete("{$prefix}/{id}", "{$controller}@destroy", $middleware),
            // Custom endpoints map to a matching method name on the controller
            default   => $this->router->get("{$prefix}/{$endpoint}", "{$controller}@{$endpoint}", $middleware),
        };
    }
}
