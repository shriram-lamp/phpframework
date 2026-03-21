<?php

/**
 * Model – Base ORM model
 *
 * All application models should extend this class. It provides:
 *   • CRUD operations (find, findAll, create, update, delete)
 *   • Soft delete (softDelete / restore / forceDelete)
 *   • Timestamps (created_at, updated_at)
 *   • Relationship methods (hasOne, hasMany, belongsTo, belongsToMany)
 *   • Tenant scoping (automatically adds tenant_id to queries)
 *   • Fillable / guarded mass-assignment protection
 *
 * Usage:
 *   class User extends Model
 *   {
 *       protected string $table     = 'users';
 *       protected bool   $softDelete = true;
 *       protected array  $fillable  = ['name', 'email', 'password'];
 *       protected array  $hidden    = ['password'];
 *   }
 *
 *   $user = User::find(1);
 *   $users = User::all(['active' => 1]);
 *   $id   = User::create(['name' => 'Alice', 'email' => 'a@b.com']);
 */

declare(strict_types=1);

namespace Core;

/**
 * Class Model
 */
abstract class Model
{
    // ── Configuration Properties (override in child class) ───────────────────

    /**
     * Database table name. Defaults to snake_case plural of class name.
     * @var string
     */
    protected string $table = '';

    /**
     * Primary key column name.
     * @var string
     */
    protected string $primaryKey = 'id';

    /**
     * Columns that can be mass-assigned. Empty = all (not recommended).
     * @var array<string>
     */
    protected array $fillable = [];

    /**
     * Columns that are NEVER mass-assigned (always takes precedence over fillable).
     * @var array<string>
     */
    protected array $guarded = ['id'];

    /**
     * Columns hidden from toArray() / JSON serialisation (e.g. passwords).
     * @var array<string>
     */
    protected array $hidden = [];

    /**
     * Enable automatic created_at / updated_at management.
     * @var bool
     */
    protected bool $timestamps = true;

    /**
     * Enable soft delete (deleted_at column).
     * When true, delete() sets deleted_at instead of removing the row.
     * @var bool
     */
    protected bool $softDelete = false;

    /**
     * When true, every query automatically includes a WHERE tenant_id = ? clause.
     * @var bool
     */
    protected bool $tenantScoped = false;

    // ── Static CRUD API ───────────────────────────────────────────────────────

    /**
     * Find a single record by primary key.
     *
     * @param  int|string $id
     * @return array<string,mixed>|null  Record data, or null if not found.
     */
    public static function find(int|string $id): ?array
    {
        $instance = new static();
        $row = $instance->newQuery()
            ->where($instance->primaryKey, $id)
            ->first();

        return $row ? $instance->filterHidden($row) : null;
    }

    /**
     * Find a record by primary key or abort with a 404 response.
     *
     * @param  int|string $id
     * @return array<string,mixed>
     */
    public static function findOrFail(int|string $id): array
    {
        $row = static::find($id);
        if ($row === null) {
            Response::notFound(static::class . " with ID {$id} not found.");
        }
        return $row;
    }

    /**
     * Return all records (optionally filtered by simple key=value conditions).
     *
     * @param  array<string,mixed> $conditions  Optional WHERE key=value conditions.
     * @return array<array<string,mixed>>
     */
    public static function all(array $conditions = []): array
    {
        $instance = new static();
        $query    = $instance->newQuery();

        foreach ($conditions as $column => $value) {
            $query->where($column, $value);
        }

        $rows = $query->get();
        return array_map(fn($row) => $instance->filterHidden($row), $rows);
    }

    /**
     * Return a paginated result set.
     *
     * @param  int                 $page       Page number (1-based).
     * @param  int                 $perPage    Items per page.
     * @param  array<string,mixed> $conditions Optional WHERE conditions.
     * @return array{data:array<mixed>,total:int,page:int,per_page:int}
     */
    public static function paginate(int $page = 1, int $perPage = 15, array $conditions = []): array
    {
        $instance = new static();
        $query    = $instance->newQuery();

        foreach ($conditions as $column => $value) {
            $query->where($column, $value);
        }

        $total  = $query->count();
        $offset = ($page - 1) * $perPage;

        $rows = $instance->newQuery();
        foreach ($conditions as $column => $value) {
            $rows->where($column, $value);
        }

        $items = $rows->limit($perPage)->offset($offset)->get();
        $items = array_map(fn($row) => $instance->filterHidden($row), $items);

        return ['data' => $items, 'total' => $total, 'page' => $page, 'per_page' => $perPage];
    }

    /**
     * Insert a new record and return its primary key.
     *
     * Applies fillable/guarded filtering and adds timestamps if enabled.
     *
     * @param  array<string,mixed> $data
     * @return int New record ID.
     */
    public static function create(array $data): int
    {
        $instance = new static();
        $data     = $instance->filterFillable($data);

        if ($instance->timestamps) {
            $now = date('Y-m-d H:i:s');
            $data['created_at'] = $now;
            $data['updated_at'] = $now;
        }

        // Inject tenant_id automatically when tenant scoping is active
        if ($instance->tenantScoped) {
            $tenantId = TenantManager::getTenantId();
            if ($tenantId !== null) {
                $data['tenant_id'] = $tenantId;
            }
        }

        return Database::getInstance()->table($instance->getTable())->insert($data);
    }

    /**
     * Update a record by primary key.
     *
     * @param  int|string          $id
     * @param  array<string,mixed> $data
     * @return int Number of affected rows.
     */
    public static function update(int|string $id, array $data): int
    {
        $instance = new static();
        $data     = $instance->filterFillable($data);

        if ($instance->timestamps) {
            $data['updated_at'] = date('Y-m-d H:i:s');
        }

        return $instance->newQuery()
            ->where($instance->primaryKey, $id)
            ->update($data);
    }

    /**
     * Soft-delete or permanently delete a record by primary key.
     *
     * When $softDelete is true on the model, this sets deleted_at.
     * To permanently delete a soft-delete record, use forceDelete().
     *
     * @param  int|string $id
     * @return int Number of affected rows.
     */
    public static function delete(int|string $id): int
    {
        $instance = new static();

        if ($instance->softDelete) {
            return $instance->newQuery()
                ->where($instance->primaryKey, $id)
                ->update(['deleted_at' => date('Y-m-d H:i:s')]);
        }

        return $instance->newQuery()
            ->where($instance->primaryKey, $id)
            ->delete();
    }

    /**
     * Restore a soft-deleted record (set deleted_at = NULL).
     *
     * @param  int|string $id
     * @return int Number of affected rows.
     * @throws \LogicException When the model does not use soft deletes.
     */
    public static function restore(int|string $id): int
    {
        $instance = new static();

        if (!$instance->softDelete) {
            throw new \LogicException(static::class . ' does not use soft deletes.');
        }

        return Database::getInstance()
            ->table($instance->getTable())
            ->where($instance->primaryKey, $id)
            ->update(['deleted_at' => null]);
    }

    /**
     * Permanently delete a record, even when soft deletes are enabled.
     *
     * @param  int|string $id
     * @return int
     */
    public static function forceDelete(int|string $id): int
    {
        $instance = new static();

        return Database::getInstance()
            ->table($instance->getTable())
            ->where($instance->primaryKey, $id)
            ->delete();
    }

    /**
     * Return soft-deleted records (those with a non-null deleted_at).
     *
     * @return array<array<string,mixed>>
     * @throws \LogicException When the model does not use soft deletes.
     */
    public static function onlyTrashed(): array
    {
        $instance = new static();

        if (!$instance->softDelete) {
            throw new \LogicException(static::class . ' does not use soft deletes.');
        }

        $rows = Database::getInstance()
            ->table($instance->getTable())
            ->whereNotNull('deleted_at')
            ->get();

        return array_map(fn($row) => $instance->filterHidden($row), $rows);
    }

    // ── Relationship Methods ──────────────────────────────────────────────────

    /**
     * Define a hasOne relationship.
     *
     * Loads a single related record where {relatedTable}.{foreignKey} = this.{localKey}.
     *
     * @param  string      $relatedModel Fully-qualified related model class.
     * @param  string      $foreignKey   Column on the related table.
     * @param  string      $localKey     Column on this table (default: primary key).
     * @param  mixed       $localValue   The value of $localKey for this record.
     * @return array<string,mixed>|null
     */
    public function hasOne(string $relatedModel, string $foreignKey, string $localKey, mixed $localValue): ?array
    {
        /** @var Model $related */
        $related = new $relatedModel();
        return Database::getInstance()
            ->table($related->getTable())
            ->where($foreignKey, $localValue)
            ->first();
    }

    /**
     * Define a hasMany relationship.
     *
     * Loads all related records where {relatedTable}.{foreignKey} = this.{localKey}.
     *
     * @param  string $relatedModel
     * @param  string $foreignKey
     * @param  string $localKey
     * @param  mixed  $localValue
     * @return array<array<string,mixed>>
     */
    public function hasMany(string $relatedModel, string $foreignKey, string $localKey, mixed $localValue): array
    {
        /** @var Model $related */
        $related = new $relatedModel();
        return Database::getInstance()
            ->table($related->getTable())
            ->where($foreignKey, $localValue)
            ->get();
    }

    /**
     * Define a belongsTo relationship.
     *
     * Loads the owner record where {ownerTable}.{ownerKey} = this.{foreignKey}.
     *
     * @param  string $ownerModel  Fully-qualified owner model class.
     * @param  string $foreignKey  Column on this table holding the owner ID.
     * @param  string $ownerKey    Primary key column on the owner table (default: 'id').
     * @param  mixed  $foreignValue The value of $foreignKey for this record.
     * @return array<string,mixed>|null
     */
    public function belongsTo(string $ownerModel, string $foreignKey, string $ownerKey, mixed $foreignValue): ?array
    {
        /** @var Model $owner */
        $owner = new $ownerModel();
        return Database::getInstance()
            ->table($owner->getTable())
            ->where($ownerKey, $foreignValue)
            ->first();
    }

    /**
     * Define a belongsToMany (many-to-many) relationship via a pivot table.
     *
     * @param  string $relatedModel      Fully-qualified related model class.
     * @param  string $pivotTable        Pivot/junction table name.
     * @param  string $localForeignKey   Pivot column pointing to this model.
     * @param  string $relatedForeignKey Pivot column pointing to the related model.
     * @param  mixed  $localValue        Value of the local primary key.
     * @return array<array<string,mixed>>
     */
    public function belongsToMany(
        string $relatedModel,
        string $pivotTable,
        string $localForeignKey,
        string $relatedForeignKey,
        mixed  $localValue
    ): array {
        /** @var Model $related */
        $related      = new $relatedModel();
        $relatedTable = $related->getTable();
        $db           = Database::getInstance();

        // Get related IDs from the pivot table
        $pivotRows = $db->table($pivotTable)
            ->where($localForeignKey, $localValue)
            ->get();

        $relatedIds = array_column($pivotRows, $relatedForeignKey);

        if (empty($relatedIds)) {
            return [];
        }

        return $db->table($relatedTable)
            ->whereIn($related->primaryKey, $relatedIds)
            ->get();
    }

    // ── Query Builder Factory ─────────────────────────────────────────────────

    /**
     * Return a fresh Database query builder instance scoped to this model's table,
     * with soft-delete and tenant filters pre-applied.
     *
     * @return Database
     */
    protected function newQuery(): Database
    {
        $query = Database::getInstance()->table($this->getTable());

        // Exclude soft-deleted records by default
        if ($this->softDelete) {
            $query->whereNull('deleted_at');
        }

        // Restrict to the current tenant automatically
        if ($this->tenantScoped) {
            $tenantId = TenantManager::getTenantId();
            if ($tenantId !== null) {
                $query->where('tenant_id', $tenantId);
            }
        }

        return $query;
    }

    // ── Utility Methods ───────────────────────────────────────────────────────

    /**
     * Return the resolved table name for this model.
     *
     * If $table is empty, derives it from the class name using
     * snake_case + plural convention (e.g. BlogPost → blog_posts).
     *
     * @return string
     */
    public function getTable(): string
    {
        if ($this->table !== '') {
            return $this->table;
        }
        return class_to_table(static::class);
    }

    /**
     * Filter data through the $fillable / $guarded lists.
     *
     * @param  array<string,mixed> $data
     * @return array<string,mixed>
     */
    protected function filterFillable(array $data): array
    {
        // Always remove guarded columns
        foreach ($this->guarded as $col) {
            unset($data[$col]);
        }

        // When fillable is defined, keep only those columns
        if (!empty($this->fillable)) {
            $data = array_intersect_key($data, array_flip($this->fillable));
        }

        return $data;
    }

    /**
     * Remove hidden columns from a result row.
     *
     * @param  array<string,mixed> $row
     * @return array<string,mixed>
     */
    protected function filterHidden(array $row): array
    {
        foreach ($this->hidden as $col) {
            unset($row[$col]);
        }
        return $row;
    }
}
