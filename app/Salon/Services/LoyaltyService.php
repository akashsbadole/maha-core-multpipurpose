<?php

namespace App\Salon\Services;

use App\Models\InvoiceAdjustment;
use App\Models\Party;
use App\Models\Payment;
use App\Salon\Support\Loyalty;

/**
 * Derived loyalty balance (no stored column):
 *  earned   = pointsFor(all payments received from the party)
 *  redeemed = loyalty adjustments on the party's invoices, in paise, / redeem rate
 *  available = earned - redeemed (never below zero)
 */
class LoyaltyService
{
    public function __construct(private readonly SettingsService $settings)
    {
    }

    public function earnedFor(int|Party $party): int
    {
        $partyId = $party instanceof Party ? (int) $party->id : (int) $party;
        $paidPaise = (int) Payment::where('party_id', $partyId)->sum('amount_paise');

        return Loyalty::pointsFor($paidPaise, (int) $this->settings->current()->earn_points_per_rupee);
    }

    public function redeemedPaiseFor(int|Party $party): int
    {
        $partyId = $party instanceof Party ? (int) $party->id : (int) $party;

        $total = (int) InvoiceAdjustment::where('reason', 'loyalty')
            ->whereHas('invoice', fn ($q) => $q->where('party_id', $partyId))
            ->sum('amount_paise');

        return abs($total);
    }

    public function redeemedFor(int|Party $party): int
    {
        $rate = (int) $this->settings->current()->redeem_paise_per_point;
        if ($rate <= 0) {
            return 0;
        }

        return intdiv($this->redeemedPaiseFor($party), $rate);
    }

    public function availableFor(int|Party $party): int
    {
        return max(0, $this->earnedFor($party) - $this->redeemedFor($party));
    }
}
