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

            case 'coaching':
                return [
                    ['key' => 'absent_today', 'value' => \App\Coaching\Models\Attendance::whereDate('on_date', $date)->where('present', false)->count()],
                    ['key' => 'unpaid_fees', 'value' => \App\Coaching\Models\CoachingBill::where('period', substr($date, 0, 7))
                        ->whereHas('invoice', fn ($q) => $q->whereIn('status', [Invoice::STATUS_UNPAID, Invoice::STATUS_PARTIAL]))->count()],
                ];

            case 'gym':
                return [
                    ['key' => 'checkins_today', 'value' => \App\Gym\Models\Checkin::whereDate('checked_in_on', $date)->count()],
                    ['key' => 'expiring_7d', 'value' => \App\Gym\Models\Membership::expiringSoon()->count()],
                    ['key' => 'expired_members', 'value' => \App\Gym\Models\Membership::expired()->count()],
                ];

            case 'events':
                return [
                    ['key' => 'events_this_week', 'value' => \App\Events\Models\Booking::where('stage', 'confirmed')
                        ->whereDate('date_from', '>=', today())->whereDate('date_from', '<=', today()->addDays(7))->count()],
                    ['key' => 'tentative_expiring', 'value' => \App\Events\Models\Booking::where('stage', 'tentative')
                        ->whereDate('hold_expires_on', '<=', today()->addDays(3))->whereDate('hold_expires_on', '>=', today())->count()],
                ];

            case 'photographer':
                return [
                    ['key' => 'shoots_today', 'value' => \App\Photographer\Models\Booking::where('stage', 'confirmed')->whereDate('event_on', $date)->count()],
                    ['key' => 'deliverables_overdue', 'value' => \App\Photographer\Models\Deliverable::whereNull('done_on')
                        ->whereDate('due_on', '<', $date)->count()],
                ];

            case 'salon':
                return [
                    ['key' => 'appointments_today', 'value' => \App\Salon\Models\Appointment::whereDate('starts_at', $date)
                        ->whereNotIn('status', ['cancelled', 'no_show'])->count()],
                    ['key' => 'walkins_waiting', 'value' => \App\Salon\Models\Appointment::where('status', 'waiting')->where('walkin', true)->count()],
                ];

            case 'tailor':
                return [
                    ['key' => 'orders_due_today', 'value' => \App\Tailor\Models\Order::notDelivered()->whereDate('delivery_on', $date)->count()],
                    ['key' => 'overdue_orders', 'value' => \App\Tailor\Models\Order::overdue()->count()],
                ];

            case 'transport':
                return [
                    ['key' => 'pending_freight', 'value' => \App\Transport\Models\Lr::pending()->count()],
                    ['key' => 'vehicle_doc_alerts', 'value' => count(\App\Transport\Support\DocExpiry::alerts(\App\Transport\Models\Vehicle::active()->get(), today()))],
                ];

            case 'broker':
                return [
                    ['key' => 'followups_due', 'value' => \App\Broker\Models\Lead::due(today()->toDateString())->count()],
                    ['key' => 'visits_today', 'value' => \App\Broker\Models\Visit::whereDate('scheduled_at', $date)->count()],
                ];

            case 'agri':
                return [
                    ['key' => 'credit_due_week', 'value' => \App\Agri\Models\CreditSale::open()
                        ->whereBetween('expected_recovery_on', [today()->toDateString(), today()->addDays(7)->toDateString()])->count()],
                    ['key' => 'promised_today', 'value' => \App\Agri\Models\CreditSale::open()->whereDate('promised_on', $date)->count()],
                ];

            case 'dairy':
                return [
                    ['key' => 'collections_today', 'value' => \App\Dairy\Models\Collection::whereDate('on_date', $date)->count()],
                    ['key' => 'cycles_unpaid', 'value' => \App\Dairy\Models\Cycle::whereNotNull('payable_id')
                        ->whereHas('payable', fn ($q) => $q->open())->count()],
                ];

            case 'builder':
                return [
                    ['key' => 'milestones_overdue', 'value' => \App\Builder\Models\Milestone::whereDate('due_on', '<', today())
                        ->where(fn ($q) => $q->whereNull('invoice_id')
                            ->orWhereHas('invoice', fn ($i) => $i->whereIn('status', [Invoice::STATUS_UNPAID, Invoice::STATUS_PARTIAL])))
                        ->count()],
                    ['key' => 'open_projects', 'value' => \App\Builder\Models\Project::count()],
                ];
        }

        return [];
    }
}
