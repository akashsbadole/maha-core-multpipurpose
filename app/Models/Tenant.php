<?php

namespace App\Models;

use App\Support\Auditable;
use Illuminate\Database\Eloquent\Model;

class Tenant extends Model
{
    use Auditable;

    public const TYPES = ['retail', 'society', 'pharmacy', 'clinic', 'other', 'coaching', 'gym', 'events', 'tailor', 'salon', 'agri', 'dairy', 'transport', 'builder', 'photographer', 'broker', 'driving_school'];

    protected $attributes = [
        'invoice_prefix' => 'INV',
        'is_active' => true,
    ];

    protected $fillable = [
        'name', 'slug', 'business_type', 'phone', 'gstin', 'address', 'bank_details', 'signatory_name', 'upi_id', 'logo',
        'whatsapp_phone_number_id', 'whatsapp_token', 'invoice_prefix', 'default_invoice_theme', 'plan', 'trial_ends_at', 'is_active', 'catalog_published', 'require_complete_profile_for_share', 'invoice_theme_config',
    ];

    protected $hidden = ['whatsapp_token'];

    protected function casts(): array
    {
        return [
            'whatsapp_token' => 'encrypted',
            'trial_ends_at' => 'datetime',
            'is_active' => 'boolean',
            'catalog_published' => 'boolean',
            'invoice_theme_config' => 'array',
        ];
    }

    public function hasWhatsAppApi(): bool
    {
        return filled($this->whatsapp_phone_number_id) && filled($this->whatsapp_token);
    }

    public function isTrialExpired(): bool
    {
        return $this->plan === 'trial'
            && $this->trial_ends_at !== null
            && $this->trial_ends_at->isPast();
    }

    /** Returns true when the tenant is on a paid plan (basic / pro). Trial/free tenants return false. */
    public function isPaid(): bool
    {
        return in_array($this->plan, ['basic', 'pro'], true);
    }

    /**
     * @return array<int, string>
     */
    public function missingInvoiceProfileFields(): array
    {
        $missing = [];
        if (! filled($this->name)) $missing[] = 'Business name';
        if (! filled($this->phone)) $missing[] = 'Phone';
        if (! filled($this->address)) $missing[] = 'Address';
        if (! filled($this->gstin)) $missing[] = 'GSTIN/Tax ID';
        if (! filled($this->logo)) $missing[] = 'Logo';
        return $missing;
    }
}
