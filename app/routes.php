<?php

/**
 * Application Routes
 *
 * Register application-specific routes here. Routes auto-generated from
 * *.schema.json files are registered separately by ApiGenerator in index.php.
 *
 * @var \Core\Router $router  Available in scope via public/index.php
 * @var \Core\Request $request Available in scope via public/index.php
 */

use Core\Response;
use Core\Auth;

// ── Public welcome route ──────────────────────────────────────────────────────
$router->get('/', function () {
    Response::view('welcome', ['appName' => config('app.name', 'PHPFramework')]);
});

// ── Authentication endpoints (public – no JWT required) ───────────────────────
$router->post('/api/auth/register', 'App\Controllers\AuthController@register');
$router->post('/api/auth/login',    'App\Controllers\AuthController@login');
$router->post('/api/auth/refresh',  'App\Controllers\AuthController@refresh');

// ── Authenticated profile endpoint ────────────────────────────────────────────
$router->get('/api/auth/me', 'App\Controllers\AuthController@me', ['auth']);

// ── User management extras (soft-delete restore / trashed list) ───────────────
$router->get('/api/users/trashed',       'App\Controllers\UserController@trashed', ['auth']);
$router->post('/api/users/{id}/restore', 'App\Controllers\UserController@restore', ['auth']);
