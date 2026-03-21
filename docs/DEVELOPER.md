# PHPFramework – Developer Documentation

> A lightweight PHP MVC framework with auto CRUD, JWT authentication,
> multi-tenancy, reusable HTML components, and schema-driven API generation.
> Requires **PHP 8.0+** and **MySQL / MariaDB**.

---

## Table of Contents

1. [Getting Started](#1-getting-started)
2. [Directory Structure](#2-directory-structure)
3. [Configuration](#3-configuration)
4. [Routing](#4-routing)
5. [Controllers](#5-controllers)
6. [Models & ORM](#6-models--orm)
7. [Validation](#7-validation)
8. [JSON Schema System](#8-json-schema-system)
9. [Auto API Generation](#9-auto-api-generation)
10. [JWT Authentication](#10-jwt-authentication)
11. [Multi-Tenancy](#11-multi-tenancy)
12. [File Uploads](#12-file-uploads)
13. [Reusable HTML Components](#13-reusable-html-components)
14. [CLI Console](#14-cli-console)
15. [Request & Response](#15-request--response)
16. [Database Query Builder](#16-database-query-builder)

---

## 1. Getting Started

```bash
# 1. Clone and enter the project
git clone https://github.com/shriram-lamp/phpframework.git
cd phpframework

# 2. Install Composer dependencies (no runtime deps, just autoloader)
composer install

# 3. Copy and edit environment file
cp .env.example .env
# Fill in DB_DATABASE, DB_USERNAME, DB_PASSWORD, JWT_SECRET, APP_KEY

# 4. Run database migrations
php cli/console.php migrate

# 5. Start the development server
php cli/console.php serve
# or
composer serve
```

Open http://localhost:8000 in your browser.

---

## 2. Directory Structure

```
phpframework/
├── app/
│   ├── Controllers/      Application controller classes
│   ├── Middleware/        Auth and Tenant middleware
│   ├── Models/            Eloquent-style model classes
│   ├── Schemas/           (optional) module-specific schema overrides
│   └── routes.php         Manual route definitions
├── core/                  Framework engine classes (never edit unless extending)
│   ├── Router.php
│   ├── Controller.php
│   ├── Model.php
│   ├── Database.php
│   ├── Request.php
│   ├── Response.php
│   ├── Auth.php
│   ├── JWT.php
│   ├── Validator.php
│   ├── SchemaManager.php
│   ├── MigrationRunner.php
│   ├── ApiGenerator.php
│   ├── TenantManager.php
│   ├── FileUpload.php
│   ├── Component.php
│   └── helpers.php
├── config/                PHP config files (app.php, database.php, jwt.php)
├── schemas/               *.schema.json module definitions
├── migrations/            Tracks applied migrations (auto-managed)
├── public/                Web root – point your vhost/nginx here
│   ├── index.php          Front controller (single entry point)
│   └── .htaccess          Apache URL rewriting
├── resources/
│   ├── views/             PHP view templates
│   └── components/        Reusable HTML component templates
├── storage/
│   ├── uploads/           Uploaded files (tenant-isolated subdirectories)
│   └── logs/              Application log files
└── cli/
    └── console.php        CLI development tool
```

---

## 3. Configuration

All configuration lives in `config/*.php` files and reads values from `.env`.

| Config file        | Key examples                                |
|--------------------|---------------------------------------------|
| `config/app.php`   | `app.name`, `app.debug`, `app.url`          |
| `config/database.php` | `database.connections.mysql.*`           |
| `config/jwt.php`   | `jwt.secret`, `jwt.ttl`, `jwt.refresh_ttl` |

Read a value anywhere:
```php
$name   = config('app.name');
$host   = config('database.connections.mysql.host');
$secret = config('jwt.secret');
```

Read an environment variable directly:
```php
$debug = env('APP_DEBUG', false);
```

---

## 4. Routing

Define routes in `app/routes.php`.

```php
// Simple closure
$router->get('/', fn() => Response::view('welcome'));

// Controller action
$router->get('/api/users', 'App\Controllers\UserController@index');

// Route with parameter
$router->get('/api/users/{id}', 'App\Controllers\UserController@show');

// POST / PUT / DELETE
$router->post('/api/users',        'App\Controllers\UserController@store');
$router->put('/api/users/{id}',    'App\Controllers\UserController@update');
$router->delete('/api/users/{id}', 'App\Controllers\UserController@destroy');

// Resource shorthand (registers all 5 REST routes at once)
$router->resource('/api/posts', 'App\Controllers\PostController');

// Route group with shared prefix and middleware
$router->group(['prefix' => '/api', 'middleware' => ['auth', 'tenant']], function ($r) {
    $r->get('/dashboard', 'App\Controllers\DashboardController@index');
    $r->resource('/posts', 'App\Controllers\PostController');
});

// Named route
$router->get('/profile', 'App\Controllers\ProfileController@index')->name('profile');

// Generate URL for named route
$url = $router->route('profile'); // http://localhost/profile
```

### Middleware aliases

| Alias    | Class                            | Purpose                        |
|----------|----------------------------------|--------------------------------|
| `auth`   | `App\Middleware\AuthMiddleware`  | Verify JWT Bearer token        |
| `tenant` | `App\Middleware\TenantMiddleware`| Resolve and inject tenant ID   |

---

## 5. Controllers

```php
namespace App\Controllers;

use Core\Controller;
use Core\Request;
use App\Models\Post;

class PostController extends Controller
{
    public function index(Request $request): void
    {
        $page   = (int) $request->get('page', 1);
        $result = Post::paginate($page, 15);
        $this->paginated($result['data'], $result['total'], $result['page'], $result['per_page']);
    }

    public function show(Request $request): void
    {
        $post = Post::findOrFail($request->param('id'));
        $this->success($post);
    }

    public function store(Request $request): void
    {
        $data = $this->validate($request->all(), [
            'title' => 'required|min:3|max:255',
            'body'  => 'required',
        ]);
        $id = Post::create($data);
        $this->success(Post::find($id), 'Post created', 201);
    }

    public function update(Request $request): void
    {
        Post::findOrFail($request->param('id'));
        Post::update($request->param('id'), $request->all());
        $this->success(Post::find($request->param('id')));
    }

    public function destroy(Request $request): void
    {
        Post::findOrFail($request->param('id'));
        Post::delete($request->param('id'));
        $this->success(null, 'Deleted');
    }
}
```

### Response helpers (available in all controllers)

| Method                       | Description                        |
|------------------------------|------------------------------------|
| `$this->success($data)`      | 200 success envelope               |
| `$this->error($msg, $code)`  | Error envelope                     |
| `$this->paginated(...)`      | Paginated envelope with meta       |
| `$this->view('name', $data)` | Render HTML view                   |
| `$this->redirect('/url')`    | HTTP redirect                      |
| `$this->validate($data, $rules)` | Validate or abort with 422     |

---

## 6. Models & ORM

```php
namespace App\Models;

use Core\Model;

class Post extends Model
{
    protected string $table        = 'posts';
    protected bool   $softDelete   = true;   // uses deleted_at
    protected bool   $tenantScoped = true;   // auto-adds WHERE tenant_id = ?
    protected bool   $timestamps   = true;
    protected array  $fillable     = ['title', 'body', 'user_id'];
    protected array  $hidden       = [];
    protected array  $guarded      = ['id'];
}
```

### Static methods

```php
Post::find(1);                          // array|null
Post::findOrFail(1);                    // array (404 on miss)
Post::all(['user_id' => 5]);            // array of arrays
Post::paginate(1, 15, ['user_id' => 5]); // { data, total, page, per_page }
Post::create(['title' => 'Hello']);     // int (new id)
Post::update(1, ['title' => 'World']); // int (rows affected)
Post::delete(1);                        // soft-delete or hard-delete
Post::restore(1);                       // restore soft-deleted
Post::forceDelete(1);                   // permanent delete
Post::onlyTrashed();                    // soft-deleted records
```

### Relationships

```php
// In a controller or service
$post      = Post::findOrFail(1);
$postModel = new Post();

// Has-one: post has one featured image
$image = $postModel->hasOne(Image::class, 'post_id', 'id', $post['id']);

// Has-many: post has many comments
$comments = $postModel->hasMany(Comment::class, 'post_id', 'id', $post['id']);

// Belongs-to: post belongs to a user
$user = $postModel->belongsTo(User::class, 'user_id', 'id', $post['user_id']);

// Belongs-to-many (pivot): post has many tags
$tags = $postModel->belongsToMany(Tag::class, 'post_tag', 'post_id', 'tag_id', $post['id']);
```

---

## 7. Validation

```php
$data = $this->validate($request->all(), [
    'name'     => 'required|min:2|max:255',
    'email'    => 'required|email|unique:users',
    'password' => 'required|min:8|confirmed',
    'role_id'  => 'nullable|integer|exists:roles',
    'status'   => 'in:active,inactive,pending',
]);
```

| Rule            | Description                                    |
|-----------------|------------------------------------------------|
| `required`      | Must be present and non-empty                  |
| `nullable`      | Allowed to be null/absent                      |
| `string`        | Must be a string                               |
| `integer`       | Must be a whole number                         |
| `numeric`       | Must be numeric                                |
| `boolean`       | Must be true/false/1/0                         |
| `email`         | Valid email address                            |
| `min:N`         | String length or numeric value ≥ N             |
| `max:N`         | String length or numeric value ≤ N             |
| `in:a,b,c`      | Must be one of the listed values               |
| `regex:/pat/`   | Must match regex                               |
| `unique:table`  | Must not exist in `table`.`field`              |
| `unique:table,col` | Must not exist in `table`.`col`            |
| `exists:table`  | Must exist in `table`.`id`                     |
| `exists:table,col` | Must exist in `table`.`col`                |
| `confirmed`     | Must equal `{field}_confirmation`              |

---

## 8. JSON Schema System

Create a `*.schema.json` file in `schemas/` to define a database module:

```json
{
    "module":       "Post",
    "tableName":    "posts",
    "tenantScoped": true,
    "softDelete":   true,
    "apiEndpoints": {
        "public":  ["index", "show"],
        "private": ["store", "update", "destroy"]
    },
    "fields": [
        { "name": "id",         "type": "bigint",    "primaryKey": true, "autoIncrement": true, "nullable": false },
        { "name": "tenant_id",  "type": "bigint",    "nullable": true,   "index": true },
        { "name": "title",      "type": "varchar",   "length": 255, "nullable": false },
        { "name": "body",       "type": "text",      "nullable": true },
        { "name": "user_id",    "type": "bigint",    "nullable": false,  "index": true },
        { "name": "created_at", "type": "timestamp", "nullable": true },
        { "name": "updated_at", "type": "timestamp", "nullable": true },
        { "name": "deleted_at", "type": "timestamp", "nullable": true }
    ],
    "relations": [
        { "type": "belongsTo", "model": "User", "foreignKey": "user_id", "ownerKey": "id" }
    ],
    "validation": {
        "store":  { "title": "required|min:3|max:255", "body": "required" },
        "update": { "title": "nullable|min:3|max:255" }
    }
}
```

### Supported field types

`bigint`, `int`, `smallint`, `tinyint`, `float`, `double`, `decimal`,
`varchar`, `char`, `text`, `longtext`,
`boolean`/`bool`, `json`, `enum`,
`timestamp`, `datetime`, `date`, `time`

### Supported relation types

| Type           | Description                                    |
|----------------|------------------------------------------------|
| `hasOne`       | One-to-one (foreign key on related table)      |
| `hasMany`      | One-to-many (foreign key on related table)     |
| `belongsTo`    | Inverse of hasOne/hasMany                      |
| `belongsToMany`| Many-to-many via pivot table                   |

---

## 9. Auto API Generation

`ApiGenerator` reads every `*.schema.json` and registers REST routes automatically.
This happens transparently in `public/index.php` – you don't need to register routes manually
for standard CRUD.

**Example** — schema `post.schema.json` with private store/update/destroy and public index/show:

| Method | URI            | Middleware | Action                         |
|--------|----------------|------------|--------------------------------|
| GET    | /api/posts     | –          | PostController@index           |
| GET    | /api/posts/{id}| –          | PostController@show            |
| POST   | /api/posts     | auth       | PostController@store           |
| PUT    | /api/posts/{id}| auth       | PostController@update          |
| DELETE | /api/posts/{id}| auth       | PostController@destroy         |

---

## 10. JWT Authentication

### Register
```http
POST /api/auth/register
Content-Type: application/json

{ "name": "Alice", "email": "alice@example.com", "password": "secret123" }
```

### Login
```http
POST /api/auth/login
Content-Type: application/json

{ "email": "alice@example.com", "password": "secret123" }
```
Response:
```json
{
  "success": true,
  "data": {
    "access_token":  "eyJ...",
    "refresh_token": "eyJ...",
    "user": { "id": 1, "name": "Alice", ... }
  }
}
```

### Use the token
```http
GET /api/auth/me
Authorization: Bearer eyJ...
```

### Refresh
```http
POST /api/auth/refresh
Content-Type: application/json

{ "refresh_token": "eyJ..." }
```

### In middleware / controllers
```php
use Core\Auth;

$user = Auth::user($request);          // full DB lookup
$ok   = Auth::check($request);          // fast JWT check (no DB)
$can  = Auth::can($request, 'posts.write');
$isAdmin = Auth::hasRole($request, 'admin');
```

---

## 11. Multi-Tenancy

Add `TenantMiddleware` to routes that should be tenant-scoped:

```php
$router->group(['middleware' => ['auth', 'tenant']], function ($r) {
    $r->resource('/api/posts', 'App\Controllers\PostController');
});
```

Then in your model set `$tenantScoped = true`:
```php
protected bool $tenantScoped = true;
```

Every query on that model will automatically include `WHERE tenant_id = <current_tenant_id>`.

The tenant is resolved from:
1. `tenant_id` claim inside the JWT payload
2. Subdomain: `acme.example.com` → looks up `tenants` table where `slug = 'acme'`

---

## 12. File Uploads

```php
use Core\FileUpload;

public function uploadAvatar(Request $request): void
{
    if (!$request->hasFile('avatar')) {
        $this->error('No file uploaded.', 400);
    }

    $upload = new FileUpload($request->file('avatar'));
    $upload->setAllowedTypes(['image/jpeg', 'image/png', 'image/webp']);
    $upload->setMaxSizeMb(5);

    if (!$upload->isValid()) {
        $this->error($upload->getError(), 422);
    }

    $meta = $upload->save('uploads');
    // $meta = ['uuid', 'filename', 'original_name', 'path', 'url', 'size', 'mime']

    $this->success($meta, 'File uploaded successfully.');
}
```

Files are stored at `storage/uploads/{tenant_id}/{uuid}.{ext}`.
When not in multi-tenant mode the tenant subfolder is omitted.

---

## 13. Reusable HTML Components

Components live in `resources/components/*.php` and receive `$props` and `$slot`.

```php
// Render an alert
echo Component::render('alert', [
    'type'    => 'success',
    'message' => 'Your changes have been saved.',
]);

// Render a button with a slot
echo Component::render('button', ['variant' => 'danger'], 'Delete account');
```

**Creating a component** (`resources/components/card.php`):
```php
<div class="card" style="border:1px solid #e2e8f0;border-radius:10px;padding:24px">
    <?php if (!empty($props['title'])): ?>
        <h3><?= htmlspecialchars($props['title']) ?></h3>
    <?php endif; ?>
    <div><?= $slot ?></div>
</div>
```

---

## 14. CLI Console

```bash
# Migrations
php cli/console.php migrate
php cli/console.php migrate:fresh      # ⚠ destructive
php cli/console.php migrate:rollback

# Scaffold files
php cli/console.php make:schema post       # creates schemas/post.schema.json
php cli/console.php make:model Post        # creates app/Models/Post.php
php cli/console.php make:controller Post   # creates app/Controllers/PostController.php

# Generate from schema
php cli/console.php generate:model Post          # generates app/Models/Post.php from schema
php cli/console.php generate:controller Post     # generates app/Controllers/PostController.php

# Dev server
php cli/console.php serve              # http://localhost:8000
php cli/console.php serve 0.0.0.0 9000 # custom host/port
```

---

## 15. Request & Response

### Request
```php
$request->input('name')          // GET + POST + JSON body
$request->get('page', 1)         // query string
$request->post('email')          // POST field
$request->file('avatar')         // uploaded file ($_FILES entry)
$request->hasFile('avatar')      // bool
$request->param('id')            // route parameter
$request->all()                  // all input
$request->only(['name','email'])  // subset
$request->except(['password'])    // exclude keys
$request->bearerToken()          // Authorization: Bearer <token>
$request->method()               // 'GET'|'POST'|'PUT'|'DELETE'|'PATCH'
$request->path()                 // '/api/users/42'
$request->isAjax()               // X-Requested-With check
$request->wantsJson()            // Accept: application/json check
$request->ip()                   // client IP
```

### Response (static)
```php
Response::success($data, 'OK', 200);
Response::error('Not found', 404);
Response::created($data);
Response::noContent();
Response::unauthorized();
Response::forbidden();
Response::notFound();
Response::validationError($errors);
Response::json($raw, 200);
Response::view('auth.login', ['error' => '...']);
Response::redirect('/login');
Response::download('/path/to/file.pdf', 'report.pdf');
Response::paginated($items, $total, $page, $perPage);
```

---

## 16. Database Query Builder

```php
$db = Database::getInstance();

// Select
$users = $db->table('users')
    ->select(['id', 'name', 'email'])
    ->where('active', 1)
    ->where('age', '>', 18)
    ->orWhere('role_id', 1)
    ->whereIn('status', ['active', 'pending'])
    ->whereNull('deleted_at')
    ->orderBy('name', 'ASC')
    ->limit(20)
    ->offset(0)
    ->get();

// First row
$user = $db->table('users')->where('email', 'a@b.com')->first();

// Count
$total = $db->table('users')->where('active', 1)->count();

// Insert
$id = $db->table('users')->insert(['name' => 'Bob', 'email' => 'b@c.com']);

// Update
$db->table('users')->where('id', 1)->update(['name' => 'Alice']);

// Delete
$db->table('users')->where('id', 1)->delete();

// Raw query
$rows = $db->query('SELECT * FROM users WHERE id = ?', [1]);

// Transactions
$db->transaction(function ($db) {
    $db->table('users')->insert([...]);
    $db->table('profiles')->insert([...]);
});
```

---

*Generated by PHPFramework. Happy coding! 🚀*
