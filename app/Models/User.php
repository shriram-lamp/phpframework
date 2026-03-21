<?php

/**
 * User Model
 *
 * Represents a user account. Extends the base Model with soft delete
 * and hides the password hash from serialised output.
 */

declare(strict_types=1);

namespace App\Models;

use Core\Model;

/**
 * Class User
 */
class User extends Model
{
    /** @var string Database table name. */
    protected string $table = 'users';

    /** @var bool Soft delete enabled – deleted_at is set instead of removing rows. */
    protected bool $softDelete = true;

    /** @var bool Tenant scoping disabled – users table is global. */
    protected bool $tenantScoped = false;

    /** @var bool Auto-manage created_at / updated_at. */
    protected bool $timestamps = true;

    /**
     * Columns that can be mass-assigned.
     * @var array<string>
     */
    protected array $fillable = [
        'tenant_id',
        'name',
        'email',
        'password',
        'role_id',
        'email_verified_at',
    ];

    /**
     * Columns never returned in API responses (e.g. password hash).
     * @var array<string>
     */
    protected array $hidden = ['password', 'remember_token'];

    /**
     * Columns that cannot be mass-assigned.
     * @var array<string>
     */
    protected array $guarded = ['id'];
}
