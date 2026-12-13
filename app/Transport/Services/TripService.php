<?php

namespace App\Transport\Services;

use App\Models\Party;
use App\Models\PayablePayment;
use App\Services\PayableService;
use App\Support\Money;
use App\Transport\Models\Driver;
use App\Transport\Models\Lr;
use App\Transport\Models\Trip;
use App\Transport\Models\TripExpense;
use App\Transport\Support\TripProfit;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

class TripService
{
    public function __construct(private readonly PayableService $payables)
    {
    }

    /**
     * Record a trip expense. When a vendor party is given, the expense is
     * also booked as a payable to that vendor and paid out in the same
     * transaction, and the expense row links to the payable.
     */
    public function expenses(Trip $trip, string $kind, string $label, string|int|float $rupees, Party|int|null $vendorPartyId = null, ?string $method = null, ?string $date = null): TripExpense
    {
        if (! in_array($kind, TripExpense::KINDS, true)) {
            throw new InvalidArgumentException('Unknown expense kind.');
        }
        $amountPaise = Money::toPaise($rupees);
        if ($amountPaise <= 0) {
            throw new InvalidArgumentException('Expense amount must be positive.');
        }

        $vendor = $vendorPartyId instanceof Party
            ? $vendorPartyId
            : ($vendorPartyId === null ? null : Party::whereKey((int) $vendorPartyId)->first()
                ?? throw new InvalidArgumentException('Vendor party not found for this business.'));

        $spentOn = $date ? \Illuminate\Support\Carbon::parse($date)->toDateString() : today()->toDateString();

        return DB::transaction(function () use ($trip, $kind, $label, $amountPaise, $vendor, $method, $spentOn) {
            $expense = TripExpense::create([
                'trip_id' => $trip->id,
                'kind' => $kind,
                'label' => $label,
                'amount_paise' => $amountPaise,
                'spent_on' => $spentOn,
                'payable_id' => null,
            ]);

            if ($vendor !== null) {
                $payable = $this->payables->recordPayable($vendor, $amountPaise, $spentOn, $expense, $label);
                $this->payables->recordOutboundPayment($vendor, $amountPaise, [
                    'method' => $method ?? 'cash',
                    'paid_on' => $spentOn,
                ], $payable->id);

                $expense->update(['payable_id' => $payable->id]);
            }

            return $expense->refresh();
        });
    }

    /**
     * Cash advanced to the trip's driver: booked as a payable (source = the
     * trip) and paid out immediately. This is NOT a trip expense — it is kept
     * out of profit and reported separately by profit().
     */
    public function driverAdvance(Trip $trip, string|int|float $rupees, ?string $method = null, ?string $date = null): PayablePayment
    {
        $amountPaise = Money::toPaise($rupees);
        if ($amountPaise <= 0) {
            throw new InvalidArgumentException('Advance amount must be positive.');
        }

        $driver = $trip->driver;
        if ($driver === null) {
            throw new InvalidArgumentException('This trip has no driver.');
        }

        $paidOn = $date ? \Illuminate\Support\Carbon::parse($date)->toDateString() : today()->toDateString();

        return DB::transaction(function () use ($trip, $driver, $amountPaise, $method, $paidOn) {
            $payable = $this->payables->recordPayable($driver, $amountPaise, $paidOn, $trip, 'Driver advance');
            // settle this advance first; any excess stays as advance-to-driver
            return $this->payables->recordOutboundPayment($driver, $amountPaise, [
                'method' => $method ?? 'cash',
                'paid_on' => $paidOn,
            ], $payable->id);
        });
    }

    /**
     * profit = freight of the trip's LRs - trip expenses (driver advance is
     * excluded and shown separately). Loading/detention are reported for
     * information but, per the module formula, are not part of trip profit.
     *
     * @return array{freight_paise:int, loading_paise:int, detention_paise:int, expenses_paise:int, profit_paise:int, driver_advance_paise:int}
     */
    public function profit(Trip $trip): array
    {
        $freight = (int) Lr::where('trip_id', $trip->id)->sum('freight_paise');
        $loading = (int) Lr::where('trip_id', $trip->id)->sum('loading_paise');
        $detention = (int) Lr::where('trip_id', $trip->id)->sum('detention_paise');
        $expenses = (int) TripExpense::where('trip_id', $trip->id)->sum('amount_paise');

        $advance = (int) \App\Models\Payable::where('source_type', $trip->getMorphClass())
            ->where('source_id', $trip->getKey())
            ->where('payee_type', (new Driver)->getMorphClass())
            ->sum('amount_paise');

        return [
            'freight_paise' => $freight,
            'loading_paise' => $loading,
            'detention_paise' => $detention,
            'expenses_paise' => $expenses,
            'profit_paise' => TripProfit::profit($freight, $expenses),
            'driver_advance_paise' => $advance,
            'mileage_kmpl' => $this->mileage($trip),
        ];
    }

    /** Fuel mileage in km/litre, or null when distance/fuel are missing or zero. */
    public function mileage(Trip $trip): ?float
    {
        $distance = (float) ($trip->distance_km ?? 0);
        $fuel = (float) ($trip->fuel_litres ?? 0);
        if ($distance <= 0 || $fuel <= 0) {
            return null;
        }

        return round($distance / $fuel, 2);
    }
}
