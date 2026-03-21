<?php

/**
 * Role Model
 *
 * Represents a user role. Permissions are stored as a JSON array
 * in the `permissions` column.
 */

declare(strict_types=1);

namespace App\Models;

use Core\Model;

/**
 * Class Role
 */
class Role extends Model
{
    /** @var string */
    protected string $table = 'roles';

    /** @var bool No soft delete for roles. */
    protected bool $softDelete = false;

    /** @var bool Roles are global (not tenant-scoped). */
    protected bool $tenantScoped = false;

    /** @var bool */
    protected bool $timestamps = true;

    /**
     * @var array<string>
     */
    protected array $fillable = [
        'name',
        'display_name',
        'description',
        'permissions',
    ];

    /**
     * @var array<string>
     */
    protected array $guarded = ['id'];
}
