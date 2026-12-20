<?php

namespace App\Photographer\Models;

use App\Support\Auditable;
use App\Models\Invoice;
use App\Models\Party;
use App\Tenancy\BelongsToTenant;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Booking extends Model
{
    use Auditable, BelongsToTenant;

    public const KINDS = ['wedding', 'pre_wedding', 'birthday', 'other'];

    public const STAGES = ['enquiry', 'confirmed', 'delivered', 'cancelled'];

    protected $table = 'photo_bookings';

    protected $fillable = [
        'party_id', 'package_id', 'event_kind', 'event_on', 'time_from', 'time_to',
        'venue', 'stage', 'gallery_url', 'approval_status', 'revision_notes', 'invoice_id',
    ];

    protected function casts(): array
    {
        return ['event_on' => 'date'];
    }

    public function party(): BelongsTo
    {
        return $this->belongsTo(Party::class);
    }

    public function package(): BelongsTo
    {
        return $this->belongsTo(Package::class, 'package_id');
    }

    public function invoice(): BelongsTo
    {
        return $this->belongsTo(Invoice::class);
    }

    public function quotes(): HasMany
    {
        return $this->hasMany(Quote::class)->orderBy('id');
    }

    public function assignments(): HasMany
    {
        return $this->hasMany(Assignment::class)->orderBy('id');
    }

    public function deliverables(): HasMany
    {
        return $this->hasMany(Deliverable::class)->orderBy('id');
    }

    public function expenses(): HasMany
    {
        return $this->hasMany(Expense::class)->orderBy('id');
    }
}
