<?php

namespace App\Gym\Services;

use App\Models\Invoice;
use App\Models\Party;
use App\Services\InvoiceService;
use App\Services\PaymentService;
use App\Support\Money;
use App\Gym\Models\ClassBooking;
use App\Gym\Models\GymClass;
use App\Gym\Models\Membership;
use App\Gym\Models\PtPack;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

class GymFeatureService
{
    public function __construct(
        private readonly InvoiceService $invoices,
        private readonly PaymentService $payments,
    ) {
    }

    public function sellPtPack(Party $party, string $name, int $sessions, string|int|float $priceRupees, string|int|float $collectRupees = 0, string $method = 'cash', ?string $trainerName = null, string $gstRate = '0'): PtPack
    {
        return DB::transaction(function () use ($party, $name, $sessions, $priceRupees, $collectRupees, $method, $trainerName, $gstRate) {
            $price = Money::toPaise($priceRupees);
            $invoice = null;
            if ($price > 0) {
                $invoice = $this->invoices->create($party, [
                    'issue_date' => today()->toDateString(),
                    'lines' => [['description' => trim($name) . ' (' . $sessions . ')', 'qty' => 1, 'rate' => Money::rupees($price), 'gst_rate' => $gstRate]],
                    'theme' => 'colorful',
                ]);
                $collect = Money::toPaise($collectRupees);
                if ($collect > 0 && $invoice->duePaise() > 0) {
                    $this->payments->record($party, min($collect, $invoice->duePaise()), [
                        'method' => $method, 'paid_on' => today()->toDateString(),
                    ], $invoice->id);
                }
            }

            return PtPack::create([
                'party_id' => $party->id, 'name' => trim($name),
                'total_sessions' => $sessions, 'sessions_used' => 0,
                'price_paise' => $price, 'gst_rate' => $gstRate, 'invoice_id' => $invoice?->id,
                'trainer_name' => $trainerName,
            ]);
        });
    }

    public function consumePtSession(PtPack $pack): PtPack
    {
        return DB::transaction(function () use ($pack) {
            $locked = PtPack::whereKey($pack->getKey())->lockForUpdate()->firstOrFail();
            if ($locked->remaining_sessions <= 0) {
                throw new InvalidArgumentException(__('gym.pt_exhausted'));
            }
            $locked->sessions_used += 1;
            $locked->save();

            return $locked->refresh();
        });
    }

    public function bookClass(GymClass $class, Membership $membership, string $date): ClassBooking
    {
        return DB::transaction(function () use ($class, $membership, $date) {
            $lockedClass = GymClass::whereKey($class->getKey())->lockForUpdate()->firstOrFail();

            $count = ClassBooking::where('class_id', $lockedClass->id)->whereDate('on_date', $date)->count();
            if ($count >= (int) $lockedClass->capacity) {
                throw new InvalidArgumentException(__('gym.class_full'));
            }

            try {
                return ClassBooking::create([
                    'class_id' => $lockedClass->id,
                    'membership_id' => $membership->id,
                    'on_date' => $date,
                ]);
            } catch (UniqueConstraintViolationException) {
                throw new InvalidArgumentException(__('gym.class_already_booked'));
            }
        });
    }

    /** Referral discount: 10% of plan price when the referrer has an active membership today. */
    public function referralDiscountPaise(Party $referrer, int $planPricePaise): int
    {
        $active = Membership::where('party_id', $referrer->id)
            ->whereDate('start_on', '<=', today())
            ->whereDate('end_on', '>=', today())
            ->exists();

        return $active ? (int) round($planPricePaise * 0.10) : 0;
    }
}
