#!/usr/bin/env php
<?php

/**
 * PHPFramework CLI Console
 *
 * A command-line tool for common development and maintenance tasks.
 *
 * Usage:
 *   php cli/console.php <command> [arguments]
 *
 * Available commands:
 *   migrate                      – Run all pending schema migrations
 *   migrate:fresh                – Drop all tables and re-run all migrations (⚠ destructive)
 *   migrate:rollback             – Roll back the last batch of migrations
 *   make:schema <name>           – Scaffold a new *.schema.json file
 *   make:model  <Name>           – Scaffold a new Model PHP file
 *   make:controller <Name>       – Scaffold a new Controller PHP file
 *   generate:model <Name>        – Generate a Model from its schema definition
 *   generate:controller <Name>   – Generate a Controller from its schema definition
 *   serve [host] [port]          – Start the PHP built-in development server
 */

declare(strict_types=1);

// ── Bootstrap ─────────────────────────────────────────────────────────────────
define('BASE_PATH', dirname(__DIR__));

// Load .env
$envFile = BASE_PATH . '/.env';
if (file_exists($envFile)) {
    foreach (file($envFile, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) as $line) {
        if (str_starts_with(trim($line), '#') || !str_contains($line, '=')) {
            continue;
        }
        [$k, $v] = explode('=', $line, 2);
        $k = trim($k);
        $v = trim($v);
        if (!array_key_exists($k, $_SERVER) && !array_key_exists($k, $_ENV)) {
            putenv("$k=$v");
            $_ENV[$k] = $_SERVER[$k] = $v;
        }
    }
}

// Autoloader
$autoload = BASE_PATH . '/vendor/autoload.php';
if (file_exists($autoload)) {
    require $autoload;
} else {
    spl_autoload_register(function (string $class): void {
        $file = BASE_PATH . '/' . str_replace('\\', '/', $class) . '.php';
        if (file_exists($file)) require $file;
    });
    require BASE_PATH . '/core/helpers.php';
}

// ── Argument Parsing ──────────────────────────────────────────────────────────
$args    = array_slice($argv, 1);
$command = $args[0] ?? null;
$arg1    = $args[1] ?? null;
$arg2    = $args[2] ?? null;

if ($command === null) {
    showHelp();
    exit(0);
}

// ── Command Dispatch ──────────────────────────────────────────────────────────
switch ($command) {

    // ── Database migrations ───────────────────────────────────────────────────
    case 'migrate':
        echo "\n📦 Running migrations...\n\n";
        $runner = new Core\MigrationRunner();
        $runner->migrate();
        echo "\n✅ Done.\n\n";
        break;

    case 'migrate:fresh':
        echo "\n⚠  This will DROP all tables and re-run all migrations.\n";
        echo "   Type 'yes' to confirm: ";
        $confirm = trim(fgets(STDIN));
        if ($confirm !== 'yes') {
            echo "Aborted.\n";
            exit(0);
        }
        echo "\n";
        $runner = new Core\MigrationRunner();
        $runner->fresh();
        echo "\n✅ Done.\n\n";
        break;

    case 'migrate:rollback':
        echo "\n↩  Rolling back last migration batch...\n\n";
        $runner = new Core\MigrationRunner();
        $runner->rollback();
        echo "\n✅ Done.\n\n";
        break;

    // ── Code scaffolding ──────────────────────────────────────────────────────
    case 'make:schema':
        if (!$arg1) { echo "Usage: php cli/console.php make:schema <name>\n"; exit(1); }
        makeSchema($arg1);
        break;

    case 'make:model':
        if (!$arg1) { echo "Usage: php cli/console.php make:model <Name>\n"; exit(1); }
        makeModel($arg1);
        break;

    case 'make:controller':
        if (!$arg1) { echo "Usage: php cli/console.php make:controller <Name>\n"; exit(1); }
        makeController($arg1);
        break;

    // ── Schema-driven code generation ─────────────────────────────────────────
    case 'generate:model':
        if (!$arg1) { echo "Usage: php cli/console.php generate:model <Name>\n"; exit(1); }
        generateModel($arg1);
        break;

    case 'generate:controller':
        if (!$arg1) { echo "Usage: php cli/console.php generate:controller <Name>\n"; exit(1); }
        generateController($arg1);
        break;

    // ── Development server ────────────────────────────────────────────────────
    case 'serve':
        $host = $arg1 ?? 'localhost';
        $port = $arg2 ?? '8000';
        echo "\n🌐 Starting development server at http://{$host}:{$port}\n";
        echo "   Press Ctrl+C to stop.\n\n";
        passthru("php -S {$host}:{$port} -t " . BASE_PATH . '/public');
        break;

    default:
        echo "\n❌ Unknown command: {$command}\n\n";
        showHelp();
        exit(1);
}

// ── Helper Functions ──────────────────────────────────────────────────────────

/**
 * Print usage information.
 */
function showHelp(): void
{
    echo <<<HELP

PHPFramework CLI Console
========================

Usage: php cli/console.php <command> [arguments]

Commands:
  migrate                      Run pending schema migrations
  migrate:fresh                Drop all tables and re-run migrations (destructive!)
  migrate:rollback             Roll back the last migration batch

  make:schema  <name>          Scaffold a new *.schema.json file (e.g. post)
  make:model   <Name>          Scaffold a blank Model class (e.g. Post)
  make:controller <Name>       Scaffold a blank Controller class (e.g. PostController)

  generate:model <Name>        Generate a Model from schemas/<name>.schema.json
  generate:controller <Name>   Generate a Controller from schemas/<name>.schema.json

  serve [host] [port]          Start PHP built-in server (default: localhost:8000)


HELP;
}

/**
 * Scaffold a new *.schema.json file.
 *
 * @param  string $name Module name (e.g. 'post').
 */
function makeSchema(string $name): void
{
    $name     = strtolower($name);
    $module   = studly_case($name);
    $table    = $name . 's';
    $dest     = BASE_PATH . "/schemas/{$name}.schema.json";

    if (file_exists($dest)) {
        echo "⚠  Schema already exists: {$dest}\n";
        exit(1);
    }

    $template = json_encode([
        'module'       => $module,
        'tableName'    => $table,
        'tenantScoped' => false,
        'softDelete'   => false,
        'apiEndpoints' => ['public' => [], 'private' => ['index', 'show', 'store', 'update', 'destroy']],
        'fields'       => [
            ['name' => 'id',         'type' => 'bigint',    'primaryKey' => true, 'autoIncrement' => true, 'nullable' => false],
            ['name' => 'title',      'type' => 'varchar',   'length' => 255, 'nullable' => false],
            ['name' => 'created_at', 'type' => 'timestamp', 'nullable' => true],
            ['name' => 'updated_at', 'type' => 'timestamp', 'nullable' => true],
        ],
        'relations'    => [],
        'validation'   => [
            'store'  => ['title' => 'required|min:2|max:255'],
            'update' => ['title' => 'nullable|min:2|max:255'],
        ],
    ], JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES);

    file_put_contents($dest, $template);
    echo "✅ Schema created: {$dest}\n";
}

/**
 * Scaffold a blank Model class.
 *
 * @param  string $name Model class name (e.g. 'Post').
 */
function makeModel(string $name): void
{
    $name = studly_case($name);
    $dest = BASE_PATH . "/app/Models/{$name}.php";

    if (file_exists($dest)) {
        echo "⚠  Model already exists: {$dest}\n";
        exit(1);
    }

    $content = <<<PHP
    <?php

    declare(strict_types=1);

    namespace App\Models;

    use Core\Model;

    /**
     * {$name} Model
     */
    class {$name} extends Model
    {
        protected string \$table        = '';    // Set to your table name
        protected bool   \$softDelete   = false;
        protected bool   \$tenantScoped = false;
        protected bool   \$timestamps   = true;
        protected array  \$fillable     = [];
        protected array  \$hidden       = [];
        protected array  \$guarded      = ['id'];
    }
    PHP;

    file_put_contents($dest, $content);
    echo "✅ Model created: {$dest}\n";
}

/**
 * Scaffold a blank Controller class.
 *
 * @param  string $name Controller class name (e.g. 'PostController').
 */
function makeController(string $name): void
{
    $name = studly_case(str_replace('controller', '', strtolower($name))) . 'Controller';
    $dest = BASE_PATH . "/app/Controllers/{$name}.php";

    if (file_exists($dest)) {
        echo "⚠  Controller already exists: {$dest}\n";
        exit(1);
    }

    $content = <<<PHP
    <?php

    declare(strict_types=1);

    namespace App\Controllers;

    use Core\Controller;
    use Core\Request;
    use Core\Response;

    /**
     * {$name}
     */
    class {$name} extends Controller
    {
        /**
         * @param  Request \$request
         * @return void
         */
        public function index(Request \$request): void
        {
            \$this->success([]);
        }
    }
    PHP;

    file_put_contents($dest, $content);
    echo "✅ Controller created: {$dest}\n";
}

/**
 * Generate a Model from a schema definition.
 *
 * @param  string $module Module name (e.g. 'Post').
 */
function generateModel(string $module): void
{
    $module  = studly_case($module);
    $manager = new Core\SchemaManager();
    $schema  = $manager->load($module);

    if ($schema === null) {
        echo "❌ Schema not found for module: {$module}\n";
        exit(1);
    }

    $code = $manager->generateModel($schema);
    $dest = BASE_PATH . "/app/Models/{$module}.php";

    if (file_exists($dest)) {
        echo "⚠  Model already exists: {$dest}. Overwrite? [y/N] ";
        if (strtolower(trim(fgets(STDIN))) !== 'y') {
            echo "Skipped.\n";
            exit(0);
        }
    }

    file_put_contents($dest, $code);
    echo "✅ Model generated: {$dest}\n";
}

/**
 * Generate a Controller from a schema definition.
 *
 * @param  string $module Module name (e.g. 'Post').
 */
function generateController(string $module): void
{
    $module  = studly_case($module);
    $manager = new Core\SchemaManager();
    $schema  = $manager->load($module);

    if ($schema === null) {
        echo "❌ Schema not found for module: {$module}\n";
        exit(1);
    }

    $code = $manager->generateController($schema);
    $dest = BASE_PATH . "/app/Controllers/{$module}Controller.php";

    if (file_exists($dest)) {
        echo "⚠  Controller already exists: {$dest}. Overwrite? [y/N] ";
        if (strtolower(trim(fgets(STDIN))) !== 'y') {
            echo "Skipped.\n";
            exit(0);
        }
    }

    file_put_contents($dest, $code);
    echo "✅ Controller generated: {$dest}\n";
}
