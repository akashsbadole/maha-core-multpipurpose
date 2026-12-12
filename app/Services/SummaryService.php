<?php

namespace App\Services;

use App\Models\Invoice;
use App\Models\Party;
use App\Models\Payment;
use Illuminate\Support\Facades\DB;

/** Figures for the owner's end-of-day summary. All queries are tenant-scoped through the models. */
class SummaryService
{
    /**
     * @return array{
     *   billed_count:int, billed_paise:int, still_due_paise:int,
     *   collected_paise:int, by_method:array<string,int>,
     *   receivable_paise:int, overdue_paise:int,
     *   top_debtors:array<int, array{name:string, balance_paise:int}>,
     *   extras:array<int, array{key:string, value:int}>
     * }
     */
    public function build(string $date, string $businessType): array
    {
        $day = fn () => Invoice::where('status', '<>', Invoice::STATUS_VOID)->whereDate('issue_date', $date);

        $byMethod = Payment::whereDate('paid_on', $date)
            ->selectRaw('method, sum(amount_paise) as total')
            ->groupBy('method')
            ->pluck('total', 'method')
            ->map(fn ($v) => (int) $v)
            ->all();

        $opening = (int) Party::sum('opening_balance_paise');
        $billedAll = (int) Invoice::where('status', '<>', Invoice::STATUS_VOID)->sum('total_paise');
        $receivedAll = (int) Payment::sum('amount_paise');

        $debtors = Party::withBalance()->orderByDesc('balance_paise')->limit(3)->get()
            ->filter(fn ($p) => (int) $p->balance_paise > 0)
            ->map(fn ($p) => ['name' => $p->name, 'balance_paise' => (int) $p->balance_paise])
            ->values()->all();

        return [
            'billed_count' => $day()->count(),
            'billed_paise' => (int) $day()->sum('total_paise'),
            'still_due_paise' => (int) $day()->sum(DB::raw('total_paise - paid_paise')),
            'collected_paise' => array_sum($byMethod),
            'by_method' => $byMethod,
            'receivable_paise' => $opening + $billedAll - $receivedAll,
            'overdue_paise' => (int) Invoice::overdue()->sum(DB::raw('total_paise - paid_paise')),
            'top_debtors' => $debtors,
            'extras' => $this->extras($date, $businessType),
        ];
    }

    /** @return array<int, array{key:string, value:int}> */
    private function extras(string $date, string $type): array
    {
        switch ($type) {
            case 'retail':
                return [['key' => 'promises_due', 'value' => \App\Retail\Models\Promise::whereDate('promised_on', $date)->pending()->count()]];

            case 'society':
                return [['key' => 'open_complaints', 'value' => \App\Society\Models\Complaint::where('status', '<>', 'resolved')->count()]];

            case 'pharmacy':
                $near = \App\Pharmacy\Support\ExpiryDate::NEAR_DAYS;
                $low = \App\Pharmacy\Models\Product::withStock()
                    ->where('products.active', true)->where('products.reorder_level', '>', 0)->get()
                    ->filter(fn ($p) => (int) $p->stock <= $p->reorder_level)->count();

                return [
                    ['key' => 'expired_batches', 'value' => \App\Pharmacy\Models\Batch::where('qty_in_stock', '>', 0)->whereDate('expiry_date', '<', today()->toDateString())->count()],
                    ['key' => 'near_expiry_batches', 'value' => \App\Pharmacy\Models\Batch::where('qty_in_stock', '>', 0)
                        ->whereBetween('expiry_date', [today()->toDateString(), today()->addDays($near)->toDateString()])->count()],
                    ['key' => 'low_stock_items', 'value' => $low],
                ];

            case 'clinic':
                $counts = \App\Clinic\Models\Appointment::whereDate('appointment_date', $date)
                    ->selectRaw('status, count(*) as c')->groupBy('status')->pluck('c', 'status');

                return [
                    ['key' => 'patients_seen', 'value' => (int) ($counts['done'] ?? 0)],
                    ['key' => 'patients_waiting', 'value' => (int) ($counts['booked'] ?? 0) + (int) ($counts['arrived'] ?? 0)],
                    ['key' => 'no_shows', 'value' => (int) ($counts['no_show'] ?? 0)],
                ];
        }

        return [];
    }
}
