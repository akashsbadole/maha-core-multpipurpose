<?php

namespace App\Dairy\Services;

use App\Models\Party;
use App\Dairy\Models\Collection;
use App\Dairy\Support\RateLookup;
use App\Dairy\Support\SlipMath;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

class CollectionService
{
    public function __construct(private readonly RateChartService $charts)
    {
    }

    public function record(Party $farmer, string $date, string $session, string|float $litres, string|float $fat, string|float $snf): Collection
    {
        if (! in_array($session, Collection::SESSIONS, true)) {
            throw new InvalidArgumentException(__('dairy.session_invalid'));
        }
        if ((float) $litres <= 0) {
            throw new InvalidArgumentException(__('dairy.litres_positive'));
        }

        $chart = $this->charts->effectiveChart($date);
        if (! $chart) {
            throw new InvalidArgumentException(__('dairy.no_rate_chart'));
        }

        $bands = $chart->lines->map(fn ($l) => $l->toBandArray())->all();
        $rate = RateLookup::findRate($bands, $fat, $snf);
        if ($rate === null) {
            throw new InvalidArgumentException(__('dairy.no_rate_for_fat'));
        }

        try {
            return Collection::create([
                'farmer_party_id' => $farmer->id,
                'on_date' => $date,
                'session' => $session,
                'litres' => $litres,
                'fat_pct' => $fat,
                'snf_pct' => $snf,
                'rate_paise_per_litre' => $rate,
                'amount_paise' => SlipMath::collectionAmountPaise($litres, $rate),
            ]);
        } catch (UniqueConstraintViolationException) {
            throw new InvalidArgumentException(__('dairy.collection_duplicate'));
        }
    }

    /** Daily sheet rows for a date: farmer => morning/evening/total litres+amount. */
    public function dailySheet(string $date): array
    {
        $rows = Collection::whereDate('on_date', $date)->with('farmer')->orderBy('farmer_party_id')->get();
        $out = [];
        foreach ($rows as $row) {
            $pid = $row->farmer_party_id;
            $out[$pid] ??= [
                'farmer' => $row->farmer,
                'morning_litres' => 0.0, 'morning_paise' => 0,
                'evening_litres' => 0.0, 'evening_paise' => 0,
                'total_litres' => 0.0, 'total_paise' => 0,
            ];
            $out[$pid][$row->session . '_litres'] += (float) $row->litres;
            $out[$pid][$row->session . '_paise'] += (int) $row->amount_paise;
            $out[$pid]['total_litres'] += (float) $row->litres;
            $out[$pid]['total_paise'] += (int) $row->amount_paise;
        }

        return array_values($out);
    }
}
