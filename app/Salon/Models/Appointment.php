<?php

namespace App\Salon\Models;

use App\Support\Auditable;
use App\Models\Party;
use App\Tenancy\BelongsToTenant;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Appointment extends Model
{
    use Auditable, BelongsToTenant;

    protected $table = 'salon_appointments';

    public const STATUSES = ['booked', 'waiting', 'in_chair', 'done', 'no_show', 'cancelled'];

    protected $fillable = [
        'party_id', 'staff_id', 'starts_at', 'ends_at', 'status', 'walkin', 'queue_seq', 'notes',
    ];

    protected function casts(): array
    {
        return [
            'starts_at' => 'datetime',
            'ends_at' => 'datetime',
            'walkin' => 'boolean',
            'queue_seq' => 'integer',
        ];
    }

    public function party(): BelongsTo
    {
        return $this->belongsTo(Party::class);
    }

    public function staff(): BelongsTo
    {
        return $this->belongsTo(Staff::class, 'staff_id');
    }

    public function lines(): HasMany
    {
        return $this->hasMany(SalonLine::class, 'appointment_id')->orderBy('id');
    }

    /** Total of billable lines in paise (excluding GST and prepaid lines). */
    public function billablePaise(): int
    {
        return (int) $this->lines->whereNull('prepaid_package_id')->sum('price_paise');
    }
}
