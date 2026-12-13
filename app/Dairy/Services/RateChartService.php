<?php

namespace App\Dairy\Services;

use App\Support\Money;
use App\Dairy\Models\RateChart;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

class RateChartService
{
    /** @param array<int,array{fat_min:mixed,fat_max:mixed,snf_min?:mixed,snf_max?:mixed,rate:mixed}> $lines rupee rates */
    public function create(string $effectiveFrom, array $lines, ?string $label = null): RateChart
    {
        $lines = array_values(array_filter($lines, fn ($l) => ($l['fat_min'] ?? '') !== '' && ($l['rate'] ?? '') !== ''));
        if ($lines === []) {
            throw new InvalidArgumentException(__('dairy.rate_lines_required'));
        }

        return DB::transaction(function () use ($effectiveFrom, $lines, $label) {
            $chart = RateChart::create(['label' => $label, 'effective_from' => $effectiveFrom]);
            foreach ($lines as $line) {
                $chart->lines()->create([
                    'fat_min' => $line['fat_min'],
                    'fat_max' => $line['fat_max'] ?? $line['fat_min'],
                    'snf_min' => ($line['snf_min'] ?? '') !== '' ? $line['snf_min'] : null,
                    'snf_max' => ($line['snf_max'] ?? '') !== '' ? $line['snf_max'] : null,
                    'rate_paise_per_litre' => Money::toPaise($line['rate']),
                ]);
            }

            return $chart->refresh();
        });
    }

    public function effectiveChart(string $date): ?RateChart
    {
        return RateChart::with('lines')
            ->whereDate('effective_from', '<=', $date)
            ->orderByDesc('effective_from')->orderByDesc('id')
            ->first();
    }
}
