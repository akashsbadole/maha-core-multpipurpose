<?php

namespace App\Salon\Services;

use App\Models\Invoice;
use App\Models\Party;
use App\Services\InvoiceService;
use App\Services\PaymentService;
use App\Support\Money;
use App\Salon\Models\Appointment;
use App\Salon\Models\SalonPackage;
use App\Salon\Models\SalonService;
use App\Salon\Models\Staff;
use App\Salon\Support\AppointmentStatus;
use App\Salon\Support\Loyalty;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

class AppointmentService
{
    public function __construct(
        private readonly InvoiceService $invoices,
        private readonly PaymentService $payments,
        private readonly LoyaltyService $loyalty,
        private readonly SettingsService $settings,
    ) {
    }

    /**
     * @param  array<int,int>  $serviceIds
     * @param  array<int,int>  $lineStaffMap serviceId => staffId overrides
     */
    public function book(int $partyId, ?int $staffId, string $startsAt, array $serviceIds, bool $walkin = false, ?string $notes = null, array $lineStaffMap = []): Appointment
    {
        if ($serviceIds === []) {
            throw new InvalidArgumentException(__('salon.services_required'));
        }

        return DB::transaction(function () use ($partyId, $staffId, $startsAt, $serviceIds, $walkin, $notes, $lineStaffMap) {
            Party::whereKey($partyId)->firstOrFail();
            if ($staffId !== null) {
                Staff::whereKey($staffId)->firstOrFail();
            }
            $services = SalonService::whereIn('id', $serviceIds)->get()->keyBy('id');
            if ($services->count() !== count(array_unique($serviceIds))) {
                throw new InvalidArgumentException(__('salon.service_not_found'));
            }

            $start = Carbon::parse($startsAt);
            $minutes = (int) $services->sum('duration_minutes');
            $endsAt = $start->copy()->addMinutes($minutes);

            $seq = (int) Appointment::whereDate('starts_at', $start->toDateString())
                ->lockForUpdate()->max('queue_seq') + 1;

            $appointment = Appointment::create([
                'party_id' => $partyId,
                'staff_id' => $staffId,
                'starts_at' => $start->toDateTimeString(),
                'ends_at' => $endsAt->toDateTimeString(),
                'status' => $walkin ? AppointmentStatus::WAITING : AppointmentStatus::BOOKED,
                'walkin' => $walkin,
                'queue_seq' => $seq,
                'notes' => $notes,
            ]);

            foreach ($serviceIds as $serviceId) {
                $service = $services[$serviceId];
                $appointment->lines()->create([
                    'service_id' => $service->id,
                    'description' => $service->name,
                    'price_paise' => $service->price_paise,
                    'gst_rate' => $service->gst_rate,
                    'staff_id' => $lineStaffMap[$serviceId] ?? $staffId,
                ]);
            }

            return $appointment->refresh();
        });
    }

    /** Add a prepaid-package redemption line to an appointment (session consumed on completion). */
    public function redeemPackage(int $appointmentId, int $packageId, ?int $serviceId = null): Appointment
    {
        return DB::transaction(function () use ($appointmentId, $packageId, $serviceId) {
            $appointment = Appointment::whereKey($appointmentId)->lockForUpdate()->firstOrFail();
            $package = SalonPackage::whereKey($packageId)->lockForUpdate()->firstOrFail();

            if ($package->party_id !== $appointment->party_id) {
                throw new InvalidArgumentException(__('salon.package_party_mismatch'));
            }
            if ($package->remaining_sessions <= 0) {
                throw new InvalidArgumentException(__('salon.package_exhausted'));
            }

            $service = $serviceId ? SalonService::whereKey($serviceId)->firstOrFail() : null;

            $appointment->lines()->create([
                'service_id' => $service?->id,
                'description' => $package->name,
                'price_paise' => $service?->price_paise ?? 0,
                'gst_rate' => $service?->gst_rate ?? 0,
                'staff_id' => $appointment->staff_id,
                'prepaid_package_id' => $package->id,
            ]);

            return $appointment->refresh();
        });
    }

    public function setStatus(Appointment $appointment, string $status): Appointment
    {
        $locked = Appointment::whereKey($appointment->getKey())->firstOrFail();
        if (! AppointmentStatus::canTransition($locked->status, $status)) {
            throw new SalonRule('bad_transition');
        }
        $locked->update(['status' => $status]);

        return $locked->refresh();
    }

    /**
     * Complete + bill: invoice from non-prepaid lines, prepaid sessions consumed,
     * loyalty redemption applied as adjustment, cash and UPI recorded as two
     * separate payments preferring the invoice.
     */
    public function complete(int $appointmentId, string|int|float $cashRupees = 0, string|int|float $upiRupees = 0, int $redeemPoints = 0): Appointment
    {
        return DB::transaction(function () use ($appointmentId, $cashRupees, $upiRupees, $redeemPoints) {
            $appointment = Appointment::whereKey($appointmentId)->lockForUpdate()
                ->with(['party', 'lines', 'lines.prepaidPackage'])->firstOrFail();

            if (! AppointmentStatus::canComplete($appointment->status)) {
                throw new SalonRule('already_done');
            }

            // Product stock is consumed (and checked) at completion.
            foreach ($appointment->lines->whereNotNull('product_id') as $line) {
                $product = \App\Salon\Models\SalonProduct::whereKey($line->product_id)->lockForUpdate()->firstOrFail();
                $qty = (float) ($line->qty ?? 1);
                if ((float) $product->qty_in_stock < $qty) {
                    throw new InvalidArgumentException(__('salon.product_stock_low', ['name' => $product->name]));
                }
                $product->qty_in_stock = round((float) $product->qty_in_stock - $qty, 3);
                $product->save();
            }

            $billable = $appointment->lines->whereNull('prepaid_package_id');
            $invoice = null;

            if ($billable->isNotEmpty()) {
                $lines = $billable->map(fn ($l) => [
                    'description' => $l->description,
                    'qty' => (float) ($l->qty ?? 1), 'rate' => Money::rupees((int) $l->price_paise),
                    'gst_rate' => number_format((float) $l->gst_rate, 2, '.', ''),
                ])->all();

                $loyaltyPaise = 0;
                if ($redeemPoints > 0) {
                    $available = $this->loyalty->availableFor($appointment->party);
                    if ($redeemPoints > $available) {
                        throw new InvalidArgumentException(__('salon.loyalty_insufficient'));
                    }
                    $grossPaise = \App\Support\InvoiceCalculator::calculate($lines)['total_paise'];
                    $loyaltyPaise = min(
                        Loyalty::valuePaise($redeemPoints, (int) $this->settings->current()->redeem_paise_per_point),
                        $grossPaise,
                    );
                }

                $invoice = $this->invoices->create($appointment->party, [
                    'issue_date' => today()->toDateString(),
                    'lines' => $lines,
                ] + ($loyaltyPaise > 0 ? [
                    'adjustment_paise' => -$loyaltyPaise,
                    'adjustment_reason' => 'loyalty',
                ] : []));

                foreach (['cash' => $cashRupees, 'upi' => $upiRupees] as $method => $rupees) {
                    $amount = Money::toPaise($rupees);
                    if ($amount > 0 && $invoice->duePaise() > 0) {
                        $this->payments->record($appointment->party, min($amount, $invoice->duePaise()), [
                            'method' => $method, 'paid_on' => today()->toDateString(),
                        ], $invoice->id);
                    }
                }
            }

            foreach ($appointment->lines->whereNotNull('prepaid_package_id') as $line) {
                $package = $line->prepaidPackage;
                if ($package && $package->remaining_sessions > 0) {
                    $package->sessions_used += 1;
                    $package->save();
                }
            }

            $appointment->status = AppointmentStatus::DONE;
            $appointment->save();

            return $appointment->refresh();
        });
    }

    /** Add a retail product line (stock checked and decremented on completion). */
    public function addProductLine(int $appointmentId, int $productId, string|float $qty = 1, ?int $staffId = null): Appointment
    {
        return DB::transaction(function () use ($appointmentId, $productId, $qty, $staffId) {
            $appointment = Appointment::whereKey($appointmentId)->lockForUpdate()->firstOrFail();
            $product = \App\Salon\Models\SalonProduct::whereKey($productId)->firstOrFail();
            if ((float) $product->qty_in_stock < (float) $qty) {
                throw new InvalidArgumentException(__('salon.product_stock_low', ['name' => $product->name]));
            }

            $appointment->lines()->create([
                'product_id' => $product->id,
                'qty' => $qty,
                'description' => $product->name,
                'price_paise' => $product->price_paise,
                'gst_rate' => $product->gst_rate,
                'staff_id' => $staffId ?? $appointment->staff_id,
            ]);

            return $appointment->refresh();
        });
    }

    public function reviewLink(Appointment $appointment): ?string
    {
        $url = $this->settings->current()->review_url;
        $phone = $appointment->party?->phone;
        if (! filled($url) || ! filled($phone)) {
            return null;
        }

        return \App\Support\WhatsAppLink::to($phone, __('salon.review_msg', ['url' => $url], 'mr'));
    }

    public function sellPackage(int $partyId, string $name, int $sessions, string|int|float $priceRupees, string|int|float $collectRupees = 0, string $method = 'cash'): SalonPackage
    {
        return DB::transaction(function () use ($partyId, $name, $sessions, $priceRupees, $collectRupees, $method) {
            $party = Party::whereKey($partyId)->firstOrFail();
            $price = Money::toPaise($priceRupees);

            $invoice = null;
            if ($price > 0) {
                $invoice = $this->invoices->create($party, [
                    'issue_date' => today()->toDateString(),
                    'lines' => [[
                        'description' => trim($name) . ' (' . $sessions . ')',
                        'qty' => 1, 'rate' => Money::rupees($price), 'gst_rate' => '0',
                    ]],
                ]);
                $collect = Money::toPaise($collectRupees);
                if ($collect > 0 && $invoice->duePaise() > 0) {
                    $this->payments->record($party, min($collect, $invoice->duePaise()), [
                        'method' => $method, 'paid_on' => today()->toDateString(),
                    ], $invoice->id);
                }
            }

            return SalonPackage::create([
                'party_id' => $partyId, 'name' => trim($name),
                'total_sessions' => $sessions, 'sessions_used' => 0,
                'price_paise' => $price, 'invoice_id' => $invoice?->id,
            ]);
        });
    }
}
