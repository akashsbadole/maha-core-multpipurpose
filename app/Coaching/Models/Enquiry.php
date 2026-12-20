<?php

namespace App\Coaching\Models;

use App\Support\Auditable;
use App\Support\Phone;
use App\Tenancy\BelongsToTenant;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Model;

class Enquiry extends Model
{
    use Auditable, BelongsToTenant;

    protected $table = 'coaching_enquiries';

    public const STATUSES = ['new', 'contacted', 'follow_up', 'enrolled', 'closed'];

    protected $fillable = ['name', 'phone', 'class_name', 'source', 'status', 'follow_up_on', 'notes'];

    protected function casts(): array
    {
        return ['follow_up_on' => 'date'];
    }

    protected function phone(): Attribute
    {
        return Attribute::set(fn (?string $v) => Phone::normalize($v));
    }

    /** Follow-ups due on or before $date and not yet closed/enrolled. */
    public function scopeDue(Builder $query, string $date): Builder
    {
        return $query->whereDate('follow_up_on', '<=', $date)
            ->whereNotIn('status', ['enrolled', 'closed']);
    }
}
