<?php

namespace App\Agri\Services;

use App\Agri\Models\Purchase;
use App\Agri\Models\Target;

class TargetService
{
    /** @return array{qty:float, amount_paise:int, qty_pct:?float, amount_pct:?float} */
    public function progress(Target $target): array
    {
        $query = Purchase::where('company_party_id', $target->company_party_id)
            ->whereHas('product', function ($q) use ($target) {
                if ($target->category) {
                    $q->where('category', $target->category);
                }
            });

        $season = $target->season;
        if ($season && $season->starts_on && $season->ends_on) {
            $query->whereBetween('received_on', [$season->starts_on->toDateString(), $season->ends_on->toDateString()]);
        }

        $purchases = $query->get();
        $qty = (float) $purchases->sum('qty');
        $amount = (int) $purchases->sum(fn ($p) => (int) round((float) $p->qty * (int) $p->rate_paise));

        return [
            'qty' => $qty,
            'amount_paise' => $amount,
            'qty_pct' => $target->target_qty && (float) $target->target_qty > 0
                ? round($qty * 100 / (float) $target->target_qty, 1) : null,
            'amount_pct' => $target->target_amount_paise && (int) $target->target_amount_paise > 0
                ? round($amount * 100 / (int) $target->target_amount_paise, 1) : null,
        ];
    }
}
