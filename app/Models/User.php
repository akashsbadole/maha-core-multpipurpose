<?php

namespace App\Models;

use App\Support\Permissions;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable
{
    use HasFactory, Notifiable;

    public const ROLE_SUPER_ADMIN = 'super_admin';

    public const ROLE_OWNER = 'owner';

    public const ROLE_STAFF = 'staff';

    public const ROLE_VIEWER = 'viewer';

    public const ROLES = ['super_admin', 'owner', 'staff', 'viewer'];

    protected $attributes = [
        'is_active' => true,
        'role' => 'owner',
    ];

    protected $fillable = ['tenant_id', 'name', 'email', 'phone', 'role', 'password', 'is_active', 'permissions', 'last_login_at'];

    protected $hidden = ['password', 'remember_token'];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'is_active' => 'boolean',
            'permissions' => 'array',
            'last_login_at' => 'datetime',
        ];
    }

    public function isSuperAdmin(): bool
    {
        return $this->role === self::ROLE_SUPER_ADMIN;
    }

    public function hasPermission(string $permission): bool
    {
        if (! $this->is_active) {
            return false;
        }

        if ($this->isSuperAdmin()) {
            return true;
        }

        if (is_array($this->permissions)) {
            return in_array($permission, $this->permissions, true);
        }

        return in_array($permission, Permissions::forRole($this->role), true);
    }

    /**
     * @return array<int, string>
     */
    public function effectivePermissions(): array
    {
        if ($this->isSuperAdmin()) {
            return Permissions::all();
        }

        if (is_array($this->permissions)) {
            return array_values($this->permissions);
        }

        return Permissions::forRole($this->role);
    }

    public function tenant(): BelongsTo
    {
        return $this->belongsTo(Tenant::class);
    }
}
