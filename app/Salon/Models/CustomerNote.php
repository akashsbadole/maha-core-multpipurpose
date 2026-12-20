<?php

namespace App\Salon\Models;

use App\Support\Auditable;
use App\Models\Party;
use App\Models\User;
use App\Tenancy\BelongsToTenant;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CustomerNote extends Model
{
    use Auditable, BelongsToTenant;

    protected $table = 'salon_customer_notes';

    protected $fillable = ['party_id', 'body', 'author_id'];

    public function party(): BelongsTo
    {
        return $this->belongsTo(Party::class);
    }

    public function author(): BelongsTo
    {
        return $this->belongsTo(User::class, 'author_id');
    }
}
