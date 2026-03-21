<?php

/**
 * Router – HTTP request dispatcher
 *
 * Registers named routes for all common HTTP methods, supports route groups
 * with shared prefixes and middleware, extracts {param} URI segments, and
 * invokes the matched controller action after running its middleware stack.
 *
 * Usage:
 *   $router = new Router();
 *
 *   // Simple closure route
 *   $router->get('/', fn() => Response::view('welcome'));
 *
 *   // Controller action (ClassName@method)
 *   $router->get('/users', 'App\Controllers\UserController@index');
 *
 *   // Route with parameter
 *   $router->get('/users/{id}', 'App\Controllers\UserController@show');
 *
 *   // Route group with prefix and middleware
 *   $router->group(['prefix' => '/api', 'middleware' => ['auth']], function($r) {
 *       $r->get('/profile', 'App\Controllers\UserController@me');
 *   });
 *
 *   $router->dispatch(new Request());
 */

declare(strict_types=1);

namespace Core;

/**
 * Class Router
 */
class Router
{
    /**
     * Registered routes.
     * Each entry: ['method' => 'GET', 'uri' => '/users/{id}',
     *              'action' => callable|string, 'middleware' => [], 'name' => null]
     *
     * @var array<int,array<string,mixed>>
     */
    private array $routes = [];

    /**
     * Named route registry (name → uri).
     *
     * @var array<string,string>
     */
    private array $namedRoutes = [];

    /**
     * Current group attributes stack (prefix, middleware).
     *
     * @var array<array{prefix:string,middleware:array<string>}>
     */
    private array $groupStack = [];

    /**
     * Resolved middleware class map.
     * Maps short alias → fully qualified class name.
     *
     * @var array<string,string>
     */
    private array $middlewareAliases = [
        'auth'   => \App\Middleware\AuthMiddleware::class,
        'tenant' => \App\Middleware\TenantMiddleware::class,
    ];

    // ── Route Registration ────────────────────────────────────────────────────

    /**
     * Register a GET route.
     *
     * @param  string                  $uri
     * @param  callable|string         $action  Closure or 'Controller@method'.
     * @param  array<string>           $middleware
     * @param  string|null             $name
     * @return self (fluent – allows ->name('route.name'))
     */
    public function get(string $uri, callable|string $action, array $middleware = [], ?string $name = null): self
    {
        return $this->addRoute('GET', $uri, $action, $middleware, $name);
    }

    /** @see get() */
    public function post(string $uri, callable|string $action, array $middleware = [], ?string $name = null): self
    {
        return $this->addRoute('POST', $uri, $action, $middleware, $name);
    }

    /** @see get() */
    public function put(string $uri, callable|string $action, array $middleware = [], ?string $name = null): self
    {
        return $this->addRoute('PUT', $uri, $action, $middleware, $name);
    }

    /** @see get() */
    public function patch(string $uri, callable|string $action, array $middleware = [], ?string $name = null): self
    {
        return $this->addRoute('PATCH', $uri, $action, $middleware, $name);
    }

    /** @see get() */
    public function delete(string $uri, callable|string $action, array $middleware = [], ?string $name = null): self
    {
        return $this->addRoute('DELETE', $uri, $action, $middleware, $name);
    }

    /**
     * Set a name on the most recently registered route.
     *
     * @param  string $name Route name.
     * @return self
     */
    public function name(string $name): self
    {
        $last = count($this->routes) - 1;
        if ($last >= 0) {
            $this->routes[$last]['name']  = $name;
            $this->namedRoutes[$name]     = $this->routes[$last]['uri'];
        }
        return $this;
    }

    /**
     * Register a full REST resource for a given module.
     *
     * Registers:  GET    /prefix        → index
     *             POST   /prefix        → store
     *             GET    /prefix/{id}   → show
     *             PUT    /prefix/{id}   → update
     *             DELETE /prefix/{id}   → destroy
     *
     * @param  string        $prefix      URI prefix (e.g. '/api/users').
     * @param  string        $controller  Fully-qualified controller class name.
     * @param  array<string> $middleware  Middleware applied to all resource routes.
     * @return void
     */
    public function resource(string $prefix, string $controller, array $middleware = []): void
    {
        $this->get("{$prefix}",       "{$controller}@index",   $middleware);
        $this->post("{$prefix}",      "{$controller}@store",   $middleware);
        $this->get("{$prefix}/{id}",  "{$controller}@show",    $middleware);
        $this->put("{$prefix}/{id}",  "{$controller}@update",  $middleware);
        $this->delete("{$prefix}/{id}", "{$controller}@destroy", $middleware);
    }

    // ── Route Groups ──────────────────────────────────────────────────────────

    /**
     * Group routes under shared attributes (prefix, middleware).
     *
     * @param  array{prefix?:string,middleware?:array<string>} $attributes
     * @param  callable                                        $callback   Receives $this.
     * @return void
     */
    public function group(array $attributes, callable $callback): void
    {
        $this->groupStack[] = [
            'prefix'     => $attributes['prefix']     ?? '',
            'middleware' => $attributes['middleware']  ?? [],
        ];

        $callback($this);

        array_pop($this->groupStack);
    }

    // ── URL Generation ────────────────────────────────────────────────────────

    /**
     * Generate the URL for a named route, substituting any {param} tokens.
     *
     * @param  string              $name   Route name.
     * @param  array<string,mixed> $params Substitution values for {param} tokens.
     * @return string
     * @throws \InvalidArgumentException When the named route is not found.
     */
    public function route(string $name, array $params = []): string
    {
        if (!isset($this->namedRoutes[$name])) {
            throw new \InvalidArgumentException("Route [{$name}] is not defined.");
        }

        $uri = $this->namedRoutes[$name];
        foreach ($params as $key => $value) {
            $uri = str_replace("{{$key}}", (string) $value, $uri);
        }

        return config('app.url', '') . $uri;
    }

    // ── Dispatch ──────────────────────────────────────────────────────────────

    /**
     * Match the incoming request against registered routes and invoke
     * the handler through its middleware stack.
     *
     * Sends a 404 response if no route matches, or 405 if the URI matches
     * but the method does not.
     *
     * @param  Request $request
     * @return void
     */
    public function dispatch(Request $request): void
    {
        $method = $request->method();
        $path   = $this->normalizePath($request->path());

        $methodMatched = false;

        foreach ($this->routes as $route) {
            $pattern = $this->uriToPattern($route['uri']);

            if (!preg_match($pattern, $path, $matches)) {
                continue;
            }

            // URI matched – check method
            if ($route['method'] !== $method) {
                $methodMatched = true; // track for 405
                continue;
            }

            // Extract named capture groups as route params
            $params = array_filter($matches, fn($k) => !is_int($k), ARRAY_FILTER_USE_KEY);
            $request->setRouteParams($params);

            // Run middleware pipeline then the action
            $this->runMiddleware($route['middleware'], $request, function () use ($route, $request) {
                $this->callAction($route['action'], $request);
            });
            return;
        }

        // No route matched at all
        if ($methodMatched) {
            Response::error('Method Not Allowed', 405);
        } else {
            Response::notFound('The requested route was not found.');
        }
    }

    // ── Private Helpers ───────────────────────────────────────────────────────

    /**
     * Add a route to the registry, inheriting any active group attributes.
     *
     * @param  string          $method
     * @param  string          $uri
     * @param  callable|string $action
     * @param  array<string>   $middleware
     * @param  string|null     $name
     * @return self
     */
    private function addRoute(string $method, string $uri, callable|string $action, array $middleware, ?string $name): self
    {
        // Apply group stack
        $prefix           = '';
        $groupMiddleware  = [];
        foreach ($this->groupStack as $group) {
            $prefix          .= rtrim($group['prefix'], '/');
            $groupMiddleware  = array_merge($groupMiddleware, $group['middleware']);
        }

        $fullUri    = $prefix . '/' . ltrim($uri, '/');
        $fullUri    = $this->normalizePath($fullUri);
        $middleware = array_merge($groupMiddleware, $middleware);

        $this->routes[] = [
            'method'     => strtoupper($method),
            'uri'        => $fullUri,
            'action'     => $action,
            'middleware' => $middleware,
            'name'       => $name,
        ];

        if ($name !== null) {
            $this->namedRoutes[$name] = $fullUri;
        }

        return $this;
    }

    /**
     * Convert a route URI pattern like /users/{id}/posts/{postId}
     * into a PCRE regex with named capture groups.
     *
     * @param  string $uri
     * @return string PCRE regex.
     */
    private function uriToPattern(string $uri): string
    {
        // Escape the URI for use in a regex (slashes, dots…)
        $escaped = preg_quote($uri, '#');

        // Replace escaped {param} placeholders with named capture groups
        $pattern = preg_replace(
            '#\\\{([a-zA-Z_][a-zA-Z0-9_]*)\\\}#',
            '(?P<$1>[^/]+)',
            $escaped
        );

        return '#^' . $pattern . '$#';
    }

    /**
     * Normalize a URI path: ensure it starts with / and has no trailing slash
     * (except for root "/").
     *
     * @param  string $path
     * @return string
     */
    private function normalizePath(string $path): string
    {
        $path = '/' . ltrim($path, '/');
        if ($path !== '/') {
            $path = rtrim($path, '/');
        }
        return $path;
    }

    /**
     * Execute the middleware stack and finally the route action.
     *
     * Middleware is run in FIFO order. Each middleware receives $request
     * and a $next callable. If a middleware does not call $next(), the
     * chain stops (useful for auth guards).
     *
     * @param  array<string> $middleware
     * @param  Request       $request
     * @param  callable      $final     The route action to run after all middleware.
     * @return void
     */
    private function runMiddleware(array $middleware, Request $request, callable $final): void
    {
        if (empty($middleware)) {
            $final();
            return;
        }

        $alias = array_shift($middleware);

        // Resolve alias to class name
        $class = $this->middlewareAliases[$alias] ?? $alias;

        if (!class_exists($class)) {
            // Unknown middleware – skip and continue
            $this->runMiddleware($middleware, $request, $final);
            return;
        }

        /** @var object $instance */
        $instance = new $class();

        // The $next callable continues down the chain
        $next = function () use ($middleware, $request, $final) {
            $this->runMiddleware($middleware, $request, $final);
        };

        $instance->handle($request, $next);
    }

    /**
     * Invoke a route action (closure or Controller@method string).
     *
     * @param  callable|string $action
     * @param  Request         $request
     * @return void
     */
    private function callAction(callable|string $action, Request $request): void
    {
        if (is_callable($action)) {
            $action($request);
            return;
        }

        // Parse "ControllerClass@method" string
        if (!str_contains((string)$action, '@')) {
            Response::error("Invalid route action: {$action}", 500);
        }

        [$class, $method] = explode('@', (string)$action, 2);

        if (!class_exists($class)) {
            Response::error("Controller [{$class}] not found.", 500);
        }

        $controller = new $class();

        if (!method_exists($controller, $method)) {
            Response::error("Method [{$method}] not found on [{$class}].", 500);
        }

        $controller->$method($request);
    }
}
