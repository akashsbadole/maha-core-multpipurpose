<?php

namespace App\Photographer\Services;

use App\Models\Party;
use App\Photographer\Models\Booking;
use App\Photographer\Models\Expense;
use App\Services\PayableService;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

class ProfitService
{
    public function __construct(private readonly PayableService $payables)
    {
    }

    /**
     * invoiced = booking invoice total, else latest quote total (0 if neither)
     * costs    = expenses sum + crew assignment payouts sum
     * profit   = invoiced - costs
     *
     * @return array{invoiced_paise:int, expenses_paise:int, payouts_paise:int, costs_paise:int, profit_paise:int}
     */
    public function forBooking(Booking $booking): array
    {
        $invoiced = 0;
        if ($booking->invoice !== null) {
            $invoiced = (int) $booking->invoice->total_paise;
        } else {
            $quote = $booking->quotes()->orderByDesc('id')->first();
            $invoiced = $quote?->totalPaise() ?? 0;
        }

        $expenses = (int) $booking->expenses()->sum('amount_paise');
        $payouts = (int) $booking->assignments()->sum('payout_paise');

        return [
            'invoiced_paise' => $invoiced,
            'expenses_paise' => $expenses,
            'payouts_paise' => $payouts,
            'costs_paise' => $expenses + $payouts,
            'profit_paise' => $invoiced - $expenses - $payouts,
        ];
    }

    /**
     * Record a booking expense. When a vendor Party is given, the amount is
     * booked as a payable to that vendor and paid out in the same transaction
     * (PayableService), and the expense links to the payable. With no vendor
     * the expense row alone is created — treated as cash already paid with no
     * named payee, so no payable is opened.
     */
    public function expense(
        Booking $booking,
        string $label,
        int $amountPaise,
        ?Party $vendor = null,
        ?string $spentOn = null,
        string $method = 'cash',
    ): Expense {
        if ($amountPaise <= 0) {
            throw new InvalidArgumentException('Expense amount must be greater than zero.');
        }

        $spentOn ??= today()->toDateString();

        return DB::transaction(function () use ($booking, $label, $amountPaise, $vendor, $spentOn, $method) {
            $expense = Expense::create([
                'booking_id' => $booking->id,
                'label' => trim($label),
                'amount_paise' => $amountPaise,
                'payable_id' => null,
                'spent_on' => $spentOn,
            ]);

            if ($vendor !== null) {
                $payable = $this->payables->recordPayable($vendor, $amountPaise, $spentOn, $expense, $label);
                $this->payables->recordOutboundPayment(
                    $vendor,
                    $amountPaise,
                    ['method' => $method, 'paid_on' => $spentOn],
                    (int) $payable->id,
                );
                $expense->update(['payable_id' => $payable->id]);
            }

            return $expense->refresh();
        });
    }
}
