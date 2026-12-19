<?php

namespace App\Gym\Services;

use App\Models\Party;
use App\Services\InvoiceService;
use App\Services\PaymentService;
use App\Support\Money;
use App\Support\Phone;
use App\Gym\Models\Checkin;
use App\Gym\Models\Membership;
use App\Gym\Models\Plan;
use App\Gym\Support\MembershipDates;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

class MembershipService
{
    public function __construct(
        private readonly InvoiceService $invoices,
        private readonly PaymentService $payments,
    ) {
    }

    public function join(Party $party, Plan $plan, string $startOn, string|int|float $collectRupees = 0, string $method = 'cash', ?Party $referredBy = null, ?string $trainerName = null): Membership
    {
        return DB::transaction(function () use ($party, $plan, $startOn, $collectRupees, $method, $referredBy, $trainerName) {
            $start = \Illuminate\Support\Carbon::parse($startOn)->startOfDay();
            $end = MembershipDates::endDate($startOn, (int) $plan->duration_months);

            $lines = [[
                'description' => $plan->name . ' (' . __('gym.months', ['n' => $plan->duration_months]) . ')',
                'qty' => 1, 'rate' => Money::rupees((int) $plan->price_paise),
                'gst_rate' => number_format((float) $plan->gst_rate, 2, '.', ''),
                'hsn_sac_code' => '9999',
            ]];
            if ($plan->joining_fee_paise > 0) {
                $lines[] = [
                    'description' => __('gym.joining_fee'),
                    'qty' => 1, 'rate' => Money::rupees((int) $plan->joining_fee_paise),
                    'gst_rate' => number_format((float) $plan->gst_rate, 2, '.', ''),
                    'hsn_sac_code' => '9999',
                ];
            }

            // Referral discount: 10% off the plan price when the referrer is an active member.
            // Computed before creation so it is applied inside the invoice transaction,
            // before any party advance is matched against the gross total.
            $discount = 0;
            if ($referredBy && $referredBy->id !== $party->id) {
                $discount = app(GymFeatureService::class)->referralDiscountPaise($referredBy, (int) $plan->price_paise);
                $grossPaise = \App\Support\InvoiceCalculator::calculate($lines)['total_paise'];
                $discount = min($discount, $grossPaise);
            }

            $invoice = $this->invoices->create($party, [
                'issue_date' => today()->toDateString(),
                'lines' => $lines,
                'theme' => 'colorful',
            ] + ($discount > 0 ? [
                'adjustment_paise' => -$discount,
                'adjustment_reason' => 'discount',
                'adjustment_notes' => __('gym.referral_discount'),
            ] : []));

            $membership = Membership::create([
                'party_id' => $party->id,
                'plan_id' => $plan->id,
                'price_paise' => $plan->price_paise,
                'joining_fee_paise' => $plan->joining_fee_paise,
                'gst_rate' => $plan->gst_rate,
                'start_on' => $start->toDateString(),
                'end_on' => $end->toDateString(),
                'frozen_days_total' => 0,
                'invoice_id' => $invoice->id,
                'referred_by_party_id' => $referredBy?->id,
                'trainer_name' => $trainerName,
            ]);

            $this->collect($party, $invoice, $collectRupees, $method);

            return $membership->refresh();
        });
    }

    public function renew(Membership $membership, string|int|float $collectRupees = 0, string $method = 'cash', ?string $today = null): Membership
    {
        return DB::transaction(function () use ($membership, $collectRupees, $method, $today) {
            $locked = Membership::whereKey($membership->getKey())->lockForUpdate()->with(['party', 'plan'])->firstOrFail();
            $plan = $locked->plan;
            $period = MembershipDates::renewalPeriod($locked->end_on, $today ?? today()->toDateString(), (int) $plan->duration_months);

            $invoice = $this->invoices->create($locked->party, [
                'issue_date' => today()->toDateString(),
                'lines' => [[
                    'description' => $plan->name . ' — ' . __('gym.renewal'),
                    'qty' => 1, 'rate' => Money::rupees((int) $plan->price_paise),
                    'gst_rate' => number_format((float) $plan->gst_rate, 2, '.', ''),
                ]],
                'theme' => 'colorful',
            ]);

            $locked->update([
                'price_paise' => $plan->price_paise,
                'gst_rate' => $plan->gst_rate,
                'start_on' => $period['start']->toDateString(),
                'end_on' => $period['end']->toDateString(),
                'invoice_id' => $invoice->id,
            ]);

            $this->collect($locked->party, $invoice, $collectRupees, $method);

            return $locked->refresh();
        });
    }

    public function freeze(Membership $membership, string $fromOn, int $days): Membership
    {
        if ($days < 1) {
            throw new InvalidArgumentException(__('gym.freeze_days_min'));
        }

        return DB::transaction(function () use ($membership, $fromOn, $days) {
            $locked = Membership::whereKey($membership->getKey())->lockForUpdate()->firstOrFail();

            if ($locked->end_on->toDateString() < $fromOn) {
                throw new InvalidArgumentException(__('gym.freeze_expired'));
            }

            $locked->end_on = MembershipDates::shiftedEnd($locked->end_on, $days)->toDateString();
            $locked->frozen_days_total += $days;
            $locked->save();

            $locked->freezes()->create(['from_on' => $fromOn, 'days' => $days]);

            return $locked->refresh();
        });
    }

    /** @return array{checkin: Checkin, created: bool} */
    public function checkIn(Membership $membership, ?string $when = null): array
    {
        $at = $when ? \Illuminate\Support\Carbon::parse($when) : now();
        $date = $at->toDateString();

        $existing = Checkin::where('membership_id', $membership->id)->whereDate('checked_in_on', $date)->first();
        if ($existing) {
            return ['checkin' => $existing, 'created' => false];
        }

        $checkin = Checkin::create([
            'membership_id' => $membership->id,
            'checked_in_at' => $at->toDateTimeString(),
            'checked_in_on' => $date,
        ]);

        return ['checkin' => $checkin, 'created' => true];
    }

    public function checkInByPhone(string $phone): array
    {
        $digits = Phone::normalize($phone);
        if ($digits === null) {
            throw new InvalidArgumentException(__('gym.member_not_found'));
        }

        $party = Party::where('phone', $digits)->first();
        if (! $party) {
            throw new InvalidArgumentException(__('gym.member_not_found'));
        }

        $todayStr = today()->toDateString();
        $membership = Membership::where('party_id', $party->id)
            ->whereDate('start_on', '<=', $todayStr)
            ->whereDate('end_on', '>=', $todayStr)
            ->orderByDesc('end_on')->first();

        if (! $membership) {
            throw new InvalidArgumentException(__('gym.member_not_found'));
        }

        return $this->checkIn($membership) + ['membership' => $membership, 'party' => $party];
    }

    private function collect(Party $party, $invoice, string|int|float $collectRupees, string $method): void
    {
        $amount = Money::toPaise($collectRupees);
        if ($amount <= 0 || $invoice->duePaise() <= 0) {
            return;
        }
        $this->payments->record($party, min($amount, $invoice->duePaise()), [
            'method' => $method,
            'paid_on' => today()->toDateString(),
        ], $invoice->id);
    }
}
