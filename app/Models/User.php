<?php

namespace App\Models;

use App\Notifications\ResetPasswordNotification;
use App\Support\Auditable;
use App\Support\Email;
use App\Support\Permissions;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Facades\DB;
use Throwable;

class User extends Authenticatable
{
    use Auditable, HasFactory, Notifiable;

    public const ROLE_SUPER_ADMIN = 'super_admin';

    public const ROLE_OWNER = 'owner';

    public const ROLE_STAFF = 'staff';

    public const ROLE_VIEWER = 'viewer';

    public const ROLE_ACCOUNTANT = 'accountant';

    public const ROLES = ['super_admin', 'owner', 'staff', 'accountant', 'viewer'];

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

    protected static function booted(): void
    {
        static::updating(function (User $user): void {
            if (! $user->isDirty('email')) {
                return;
            }

            $oldEmail = $user->getOriginal('email');
            if (! is_string($oldEmail) || $oldEmail === '') {
                return;
            }

            try {
                $table = (string) config('auth.passwords.users.table', 'password_reset_tokens');
                DB::table($table)->where('email', $oldEmail)->delete();
            } catch (Throwable) {
                // Token cleanup is best-effort and must not block the save.
            }
        });
    }

    protected function email(): Attribute
    {
        return Attribute::make(
            set: fn (?string $value) => Email::normalize($value),
        );
    }

    public function sendPasswordResetNotification(#[\SensitiveParameter] $token): void
    {
        // Inactive accounts must never receive a reset link, even though the
        // broker looked them up; the controller still answers generically.
        if (! $this->is_active || blank($this->email)) {
            return;
        }

        $this->notify(new ResetPasswordNotification($token));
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

        return in_array($permission, $this->effectivePermissions(), true);
    }

    public function hasAnyPermission(string ...$permissions): bool
    {
        foreach ($permissions as $permission) {
            if ($this->hasPermission($permission)) {
                return true;
            }
        }

        return false;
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

        // Driving-school viewers get a minimal portal: attendance/lessons and support only.
        if ($this->role === self::ROLE_VIEWER && $this->tenant?->business_type === 'driving_school') {
            return ['driving_school.view', 'support.use'];
        }

        return Permissions::forRole($this->role);
    }

    public function tenant(): BelongsTo
    {
        return $this->belongsTo(Tenant::class);
    }
}
