<?php

namespace App\Dairy\Services;

use App\Models\Party;
use App\Support\Money;
use App\Dairy\Models\ShareEntry;
use InvalidArgumentException;

class ShareService
{
    public function record(Party $farmer, string $kind, string|int|float $rupees, string $date, ?string $note = null): ShareEntry
    {
        if (! in_array($kind, ShareEntry::KINDS, true)) {
            throw new InvalidArgumentException(__('dairy.share_kind_invalid'));
        }
        $amount = Money::toPaise($rupees);
        if ($amount <= 0) {
            throw new InvalidArgumentException(__('dairy.amount_positive'));
        }

        return ShareEntry::create([
            'farmer_party_id' => $farmer->id, 'kind' => $kind,
            'amount_paise' => $amount, 'on_date' => $date, 'note' => $note,
        ]);
    }

    public function balanceFor(Party $farmer): int
    {
        return (int) ShareEntry::where('farmer_party_id', $farmer->id)->get()->sum(fn (ShareEntry $e) => $e->signedPaise());
    }
}
