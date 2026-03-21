# PHPFramework

A lightweight PHP MVC framework with:

- 🏗 **MVC Architecture** — Controllers, Models, Views
- 🔌 **Flexible Router** — GET/POST/PUT/PATCH/DELETE, groups, named routes, `{params}`
- 🤖 **Auto CRUD** — Schema-driven REST API generation with zero boilerplate
- 🔐 **JWT Authentication** — Stateless token auth, no sessions, no CSRF required
- 🏢 **Multi-Tenancy** — Auto tenant scoping via JWT claim or subdomain
- 📋 **JSON Schemas** — Define tables, relations, validation, and API in one file
- 🗑 **Soft Delete** — `deleted_at` pattern with restore and force-delete
- 📤 **File Uploads** — UUID filenames, tenant-isolated storage
- 🧩 **Components** — Reusable PHP/HTML components with props and slots
- 🛡 **RBAC** — Role-based access control with JSON permission lists

**PHP 8.0+ | MySQL / MariaDB | No external runtime dependencies**

---

## Quick Start

```bash
git clone https://github.com/shriram-lamp/phpframework.git
cd phpframework
composer install
cp .env.example .env
# Edit .env with DB credentials and JWT_SECRET
php cli/console.php migrate
php cli/console.php serve          # http://localhost:8000
```

---

## REST API Endpoints

| Method | URI                     | Auth | Description              |
|--------|-------------------------|------|--------------------------|
| POST   | /api/auth/register      | –    | Register a new user      |
| POST   | /api/auth/login         | –    | Get access + refresh token |
| POST   | /api/auth/refresh       | –    | Refresh access token     |
| GET    | /api/auth/me            | ✓    | Get authenticated user   |
| GET    | /api/users              | ✓    | List users               |
| GET    | /api/users/{id}         | ✓    | Show user                |
| POST   | /api/users              | ✓    | Create user              |
| PUT    | /api/users/{id}         | ✓    | Update user              |
| DELETE | /api/users/{id}         | ✓    | Soft-delete user         |
| GET    | /api/users/trashed      | ✓    | List deleted users       |
| POST   | /api/users/{id}/restore | ✓    | Restore deleted user     |
| GET    | /api/roles              | ✓    | List roles               |
| POST   | /api/roles              | ✓    | Create role              |
| ...    | ...                     | ✓    | ...                      |

---

## CLI Commands

```bash
php cli/console.php migrate                   # Run pending migrations
php cli/console.php migrate:fresh             # Drop all & remigrate (⚠ destructive)
php cli/console.php migrate:rollback          # Rollback last batch

php cli/console.php make:schema <name>        # Scaffold new schema
php cli/console.php make:model <Name>         # Scaffold blank model
php cli/console.php make:controller <Name>    # Scaffold blank controller
php cli/console.php generate:model <Name>     # Generate model from schema
php cli/console.php generate:controller <Name># Generate controller from schema

php cli/console.php serve                     # Start dev server
```

---

## Response Format

All API responses follow a consistent JSON envelope:

```json
{
  "success": true,
  "data":    { ... },
  "message": "OK",
  "errors":  null
}
```

Paginated responses include a `meta` block:

```json
{
  "success": true,
  "data": [ ... ],
  "meta": {
    "total": 100, "per_page": 15,
    "current_page": 2, "last_page": 7
  }
}
```

---

## Documentation

See **[docs/DEVELOPER.md](docs/DEVELOPER.md)** for the full developer guide covering
routing, models, validation, schemas, auth, multi-tenancy, file uploads, components,
and the database query builder.

---

## License

MIT © shriram-lamp
