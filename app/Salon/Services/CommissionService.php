<?php

namespace App\Salon\Services;

use App\Models\PayablePayment;
use App\Services\PayableService;
use App\Support\Money;
use App\Salon\Models\SalonLine;
use App\Salon\Models\Staff;
use App\Salon\Support\AppointmentStatus;
use App\Salon\Support\Commission;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

class CommissionService
{
    public function __construct(private readonly PayableService $payables)
    {
    }

    /**
     * @return array<int, array{staff:Staff, commission_paise:int, lines_paise:int, lines_count:int}> keyed by staff id
     */
    public function report(string $from, string $to): array
    {
        $lines = SalonLine::whereNotNull('staff_id')
            ->whereHas('appointment', fn ($q) => $q->where('status', AppointmentStatus::DONE)->whereBetween('starts_at', [$from . ' 00:00:00', $to . ' 23:59:59']))
            ->with('staff')->orderBy('id')->get();

        $out = [];
        foreach ($lines as $line) {
            $staff = $line->staff;
            if (! $staff) {
                continue;
            }
            $out[$staff->id] ??= ['staff' => $staff, 'commission_paise' => 0, 'lines_paise' => 0, 'lines_count' => 0];
            $out[$staff->id]['commission_paise'] += Commission::amountFor((int) $line->price_paise, $staff->commission_pct);
            $out[$staff->id]['lines_paise'] += (int) $line->price_paise;
            $out[$staff->id]['lines_count']++;
        }

        return $out;
    }

    public function payout(Staff $staff, string|int|float $rupees, string $method, ?string $date = null): PayablePayment
    {
        $amount = Money::toPaise($rupees);
        if ($amount <= 0) {
            throw new InvalidArgumentException(__('salon.amount_positive'));
        }
        $paidOn = $date ?? today()->toDateString();

        return DB::transaction(function () use ($staff, $amount, $method, $paidOn) {
            $payable = $this->payables->recordPayable($staff, $amount, $paidOn, null, __('salon.commission'));

            return $this->payables->recordOutboundPayment($staff, $amount, [
                'method' => $method, 'paid_on' => $paidOn,
            ], $payable->id);
        });
    }
}
