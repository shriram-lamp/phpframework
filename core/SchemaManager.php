<?php

/**
 * SchemaManager – JSON schema loader and code generator
 *
 * Loads *.schema.json files from the schemas/ directory and provides
 * utilities for:
 *   • Generating MySQL CREATE TABLE SQL from the field definitions
 *   • Generating a Model PHP class stub
 *   • Generating a Controller PHP class stub
 *
 * Schema file format reference (schemas/post.schema.json):
 * {
 *   "module":       "Post",
 *   "tableName":    "posts",
 *   "tenantScoped": true,
 *   "softDelete":   true,
 *   "apiEndpoints": { "public": ["index","show"], "private": ["store","update","destroy"] },
 *   "fields": [
 *     { "name": "id",      "type": "bigint",  "primaryKey": true, "autoIncrement": true },
 *     { "name": "title",   "type": "varchar", "length": 255, "nullable": false },
 *     { "name": "body",    "type": "text",    "nullable": true },
 *     { "name": "user_id", "type": "bigint",  "nullable": false, "index": true }
 *   ],
 *   "relations": [
 *     { "type": "belongsTo", "model": "User", "foreignKey": "user_id" }
 *   ],
 *   "validation": {
 *     "store":  { "title": "required|min:3|max:255", "body": "required" },
 *     "update": { "title": "min:3|max:255" }
 *   }
 * }
 */

declare(strict_types=1);

namespace Core;

/**
 * Class SchemaManager
 */
class SchemaManager
{
    /** @var array<string,array<string,mixed>> Loaded schemas keyed by module name. */
    private array $schemas = [];

    /** @var string Directory containing *.schema.json files. */
    private string $schemaPath;

    /**
     * @param  string|null $schemaPath Override the default schemas/ directory.
     */
    public function __construct(?string $schemaPath = null)
    {
        $this->schemaPath = $schemaPath ?? base_path('schemas');
    }

    // ── Loading ───────────────────────────────────────────────────────────────

    /**
     * Load all *.schema.json files from the schema directory.
     *
     * @return array<string,array<string,mixed>> Schemas keyed by module name.
     * @throws \RuntimeException When the schema directory does not exist.
     */
    public function loadAll(): array
    {
        if (!is_dir($this->schemaPath)) {
            throw new \RuntimeException("Schema directory not found: {$this->schemaPath}");
        }

        $files = glob($this->schemaPath . '/*.schema.json') ?: [];

        foreach ($files as $file) {
            $schema = json_decode(file_get_contents($file), true);
            if (!is_array($schema) || empty($schema['module'])) {
                continue; // Skip invalid or empty files
            }
            $this->schemas[$schema['module']] = $schema;
        }

        return $this->schemas;
    }

    /**
     * Load a single schema by its module name.
     *
     * @param  string $module e.g. 'User', 'Post'
     * @return array<string,mixed>|null
     */
    public function load(string $module): ?array
    {
        if (!empty($this->schemas[$module])) {
            return $this->schemas[$module];
        }

        $file = $this->schemaPath . '/' . strtolower($module) . '.schema.json';
        if (!file_exists($file)) {
            return null;
        }

        $schema = json_decode(file_get_contents($file), true);
        if (!is_array($schema)) {
            return null;
        }

        $this->schemas[$module] = $schema;
        return $schema;
    }

    /**
     * Return all loaded schemas.
     *
     * @return array<string,array<string,mixed>>
     */
    public function all(): array
    {
        return $this->schemas;
    }

    // ── SQL Generation ────────────────────────────────────────────────────────

    /**
     * Generate a MySQL CREATE TABLE statement from a schema definition.
     *
     * @param  array<string,mixed> $schema Parsed schema array.
     * @return string SQL DDL statement.
     */
    public function generateCreateTable(array $schema): string
    {
        $table   = $schema['tableName'];
        $columns = [];
        $indexes = [];

        foreach ($schema['fields'] as $field) {
            $columns[] = $this->fieldToSql($field);

            // Collect explicit index declarations
            if (!empty($field['index']) && empty($field['primaryKey'])) {
                $indexes[] = "INDEX `idx_{$table}_{$field['name']}` (`{$field['name']}`)";
            }
            if (!empty($field['unique']) && empty($field['primaryKey'])) {
                $indexes[] = "UNIQUE KEY `uq_{$table}_{$field['name']}` (`{$field['name']}`)";
            }
        }

        $all = array_merge($columns, $indexes);
        $sql = "CREATE TABLE IF NOT EXISTS `{$table}` (\n";
        $sql .= '    ' . implode(",\n    ", $all) . "\n";
        $sql .= ") ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;";

        return $sql;
    }

    /**
     * Generate the PHP source for a Model class based on a schema.
     *
     * @param  array<string,mixed> $schema
     * @return string PHP source code.
     */
    public function generateModel(array $schema): string
    {
        $module      = $schema['module'];
        $table       = $schema['tableName'];
        $softDelete  = !empty($schema['softDelete'])   ? 'true'  : 'false';
        $tenantScope = !empty($schema['tenantScoped'])  ? 'true'  : 'false';

        // Collect fillable fields (exclude auto-managed columns)
        $autoManaged = ['id', 'created_at', 'updated_at', 'deleted_at', 'tenant_id'];
        $hidden      = [];
        $fillable    = [];

        foreach ($schema['fields'] as $f) {
            if (!in_array($f['name'], $autoManaged, true)) {
                $fillable[] = "'{$f['name']}'";
            }
            if (!empty($f['hidden'])) {
                $hidden[] = "'{$f['name']}'";
            }
        }

        $fillableStr = '[' . implode(', ', $fillable) . ']';
        $hiddenStr   = '[' . implode(', ', $hidden)   . ']';

        return <<<PHP
        <?php

        declare(strict_types=1);

        namespace App\Models;

        use Core\Model;

        /**
         * {$module} Model
         *
         * Auto-generated from schemas/{$table}.schema.json
         * You may extend this class freely.
         */
        class {$module} extends Model
        {
            protected string \$table        = '{$table}';
            protected bool   \$softDelete   = {$softDelete};
            protected bool   \$tenantScoped = {$tenantScope};
            protected bool   \$timestamps   = true;
            protected array  \$fillable     = {$fillableStr};
            protected array  \$hidden       = {$hiddenStr};
        }
        PHP;
    }

    /**
     * Generate the PHP source for a Controller class based on a schema.
     *
     * @param  array<string,mixed> $schema
     * @return string PHP source code.
     */
    public function generateController(array $schema): string
    {
        $module = $schema['module'];
        $table  = $schema['tableName'];

        return <<<PHP
        <?php

        declare(strict_types=1);

        namespace App\Controllers;

        use Core\Controller;
        use Core\Request;
        use Core\Response;
        use App\Models\\{$module};

        /**
         * {$module}Controller
         *
         * Auto-generated CRUD controller from schemas/{$table}.schema.json
         */
        class {$module}Controller extends Controller
        {
            /** List all {$module} records (paginated). */
            public function index(Request \$request): void
            {
                \$page    = (int) \$request->get('page', 1);
                \$perPage = (int) \$request->get('per_page', 15);
                \$result  = {$module}::paginate(\$page, \$perPage);
                \$this->paginated(\$result['data'], \$result['total'], \$result['page'], \$result['per_page']);
            }

            /** Show a single {$module} record. */
            public function show(Request \$request): void
            {
                \$record = {$module}::findOrFail(\$request->param('id'));
                \$this->success(\$record);
            }

            /** Create a new {$module} record. */
            public function store(Request \$request): void
            {
                \$data = \$request->all();
                \$id   = {$module}::create(\$data);
                \$this->success({$module}::find(\$id), 'Created successfully', 201);
            }

            /** Update an existing {$module} record. */
            public function update(Request \$request): void
            {
                {$module}::findOrFail(\$request->param('id'));
                {$module}::update(\$request->param('id'), \$request->all());
                \$this->success({$module}::find(\$request->param('id')), 'Updated successfully');
            }

            /** Delete a {$module} record (soft-delete when enabled). */
            public function destroy(Request \$request): void
            {
                {$module}::findOrFail(\$request->param('id'));
                {$module}::delete(\$request->param('id'));
                \$this->success(null, 'Deleted successfully');
            }
        }
        PHP;
    }

    // ── Private Helpers ───────────────────────────────────────────────────────

    /**
     * Convert a schema field definition to a SQL column definition string.
     *
     * @param  array<string,mixed> $field
     * @return string
     */
    private function fieldToSql(array $field): string
    {
        $name     = $field['name'];
        $type     = strtolower($field['type']);
        $nullable = !empty($field['nullable']);
        $default  = $field['default'] ?? null;

        // Build the SQL type string
        $sqlType = match ($type) {
            'varchar'    => 'VARCHAR(' . ($field['length'] ?? 255) . ')',
            'char'       => 'CHAR('    . ($field['length'] ?? 1)   . ')',
            'text'       => 'TEXT',
            'longtext'   => 'LONGTEXT',
            'int'        => 'INT',
            'bigint'     => 'BIGINT',
            'tinyint'    => 'TINYINT',
            'smallint'   => 'SMALLINT',
            'float'      => 'FLOAT',
            'double'     => 'DOUBLE',
            'decimal'    => 'DECIMAL(' . ($field['precision'] ?? 8) . ',' . ($field['scale'] ?? 2) . ')',
            'boolean',
            'bool'       => 'TINYINT(1)',
            'timestamp'  => 'TIMESTAMP',
            'datetime'   => 'DATETIME',
            'date'       => 'DATE',
            'time'       => 'TIME',
            'json'       => 'JSON',
            'enum'       => 'ENUM(' . implode(',', array_map(fn($v) => "'$v'", $field['values'] ?? [])) . ')',
            default      => strtoupper($type),
        };

        $col = "`{$name}` {$sqlType}";

        // AUTO_INCREMENT
        if (!empty($field['autoIncrement'])) {
            $col .= ' AUTO_INCREMENT';
        }

        // NULL / NOT NULL
        $col .= $nullable ? ' NULL' : ' NOT NULL';

        // DEFAULT value
        if ($default !== null) {
            $col .= is_string($default)
                ? " DEFAULT '" . addslashes($default) . "'"
                : " DEFAULT {$default}";
        } elseif ($nullable && !isset($field['default'])) {
            $col .= ' DEFAULT NULL';
        }

        // PRIMARY KEY
        if (!empty($field['primaryKey'])) {
            $col .= ' PRIMARY KEY';
        }

        return $col;
    }
}
