<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AuditLog extends Model
{
    public const UPDATED_AT = null;

    public const EVENT_CREATED = 'created';

    public const EVENT_UPDATED = 'updated';

    public const EVENT_DELETED = 'deleted';

    public const EVENT_LOGIN = 'login';

    public const EVENT_LOGOUT = 'logout';

    public const EVENT_PASSWORD_CHANGED = 'password_changed';

    public const EVENT_PASSWORD_RESET_REQUESTED = 'password_reset_requested';

    public const EVENT_PASSWORD_RESET = 'password_reset';

    public const EVENT_ADMIN_PASSWORD_RESET = 'admin_password_reset';

    public const EVENTS = [
        self::EVENT_CREATED,
        self::EVENT_UPDATED,
        self::EVENT_DELETED,
        self::EVENT_LOGIN,
        self::EVENT_LOGOUT,
        self::EVENT_PASSWORD_CHANGED,
        self::EVENT_PASSWORD_RESET_REQUESTED,
        self::EVENT_PASSWORD_RESET,
        self::EVENT_ADMIN_PASSWORD_RESET,
    ];

    protected $fillable = [
        'tenant_id', 'user_id', 'actor_name', 'actor_role', 'event',
        'auditable_type', 'auditable_id', 'auditable_label',
        'old_values', 'new_values', 'ip_address', 'user_agent', 'url',
    ];

    protected function casts(): array
    {
        return [
            'old_values' => 'array',
            'new_values' => 'array',
            'created_at' => 'datetime',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function tenant(): BelongsTo
    {
        return $this->belongsTo(Tenant::class);
    }

    public function eventLabel(): string
    {
        $key = 'messages.audit_event_' . $this->event;
        $label = __($key);

        return $label === $key ? $this->event : $label;
    }
}
