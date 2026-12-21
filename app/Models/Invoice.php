<?php

namespace App\Models;

use App\Support\Auditable;
use App\Tenancy\BelongsToTenant;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Invoice extends Model
{
    use Auditable, BelongsToTenant;

    public const STATUS_UNPAID = 'unpaid';
    public const STATUS_PARTIAL = 'partial';
    public const STATUS_PAID = 'paid';
    public const STATUS_VOID = 'void';

    public const TYPE_INVOICE = 'invoice';
    public const TYPE_ESTIMATE = 'estimate';
    public const TYPE_PROFORMA = 'proforma';

    protected $fillable = [
        'party_id', 'number', 'issue_date', 'due_date', 'subtotal_paise', 'tax_paise',
        'total_paise', 'paid_paise', 'status', 'document_type', 'converted_from_id', 'converted_to_id', 'notes', 'voided_at', 'tax_inclusive',
        'supplier_name', 'supplier_address', 'supplier_phone', 'supplier_gstin',
        'recipient_name', 'recipient_address', 'recipient_phone', 'recipient_gstin',
        'place_of_supply_code', 'supply_type', 'theme', 'reverse_charge',
        'cgst_paise', 'sgst_paise', 'igst_paise',
    ];

    protected function casts(): array
    {
        return [
            'issue_date' => 'date',
            'due_date' => 'date',
            'voided_at' => 'datetime',
            'subtotal_paise' => 'integer',
            'tax_paise' => 'integer',
            'total_paise' => 'integer',
            'paid_paise' => 'integer',
            'tax_inclusive' => 'boolean',
            'reverse_charge' => 'boolean',
            'cgst_paise' => 'integer',
            'sgst_paise' => 'integer',
            'igst_paise' => 'integer',
        ];
    }

    public function duePaise(): int
    {
        return max(0, $this->total_paise - $this->paid_paise);
    }

    public function scopeOpen(Builder $q): Builder
    {
        return $q->whereIn('invoices.status', [self::STATUS_UNPAID, self::STATUS_PARTIAL])
            ->where(fn ($w) => $w->where('invoices.document_type', self::TYPE_INVOICE)->orWhereNull('invoices.document_type'));
    }

    public function scopeRealInvoices(Builder $q): Builder
    {
        return $q->where(fn ($w) => $w->where('invoices.document_type', self::TYPE_INVOICE)->orWhereNull('invoices.document_type'));
    }

    public function scopeOverdue(Builder $q): Builder
    {
        return $q->realInvoices()->open()->whereNotNull('invoices.due_date')->whereDate('invoices.due_date', '<', today());
    }

    public function party(): BelongsTo
    {
        return $this->belongsTo(Party::class);
    }

    public function items(): HasMany
    {
        return $this->hasMany(InvoiceItem::class);
    }

    public function adjustments(): HasMany
    {
        return $this->hasMany(InvoiceAdjustment::class)->orderBy('id');
    }

    public function agriCreditSale(): \Illuminate\Database\Eloquent\Relations\HasOne
    {
        return $this->hasOne(\App\Agri\Models\CreditSale::class);
    }

    public function creditNotes(): HasMany
    {
        return $this->hasMany(CreditNote::class)->orderBy('id');
    }

    public function attachments(): HasMany
    {
        return $this->hasMany(InvoiceAttachment::class)->latest('id');
    }

    public function convertedFrom(): BelongsTo
    {
        return $this->belongsTo(self::class, 'converted_from_id');
    }

    public function convertedTo(): BelongsTo
    {
        return $this->belongsTo(self::class, 'converted_to_id');
    }

    public function isEstimate(): bool
    {
        return in_array($this->document_type, [self::TYPE_ESTIMATE, self::TYPE_PROFORMA], true);
    }

    public function documentTypeLabel(): string
    {
        return match ($this->document_type) {
            self::TYPE_ESTIMATE => 'Estimate',
            self::TYPE_PROFORMA => 'Proforma',
            default => 'Invoice',
        };
    }
}
