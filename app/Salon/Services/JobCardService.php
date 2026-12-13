<?php

namespace App\Salon\Services;

use App\Services\InvoiceService;
use App\Services\PaymentService;
use App\Support\Money;
use App\Salon\Models\JobCard;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

class JobCardService
{
    public function __construct(
        private readonly InvoiceService $invoices,
        private readonly PaymentService $payments,
    ) {
    }

    public function approve(JobCard $jobCard): JobCard
    {
        $jobCard->update(['approved_at' => now()]);

        return $jobCard->refresh();
    }

    public function markReady(JobCard $jobCard): JobCard
    {
        $jobCard->update(['status' => 'ready']);

        return $jobCard->refresh();
    }

    public function deliver(JobCard $jobCard, string|int|float $actualRupees, string|int|float $collectRupees = 0, string $method = 'cash'): JobCard
    {
        return DB::transaction(function () use ($jobCard, $actualRupees, $collectRupees, $method) {
            $locked = JobCard::whereKey($jobCard->getKey())->lockForUpdate()->with('party')->firstOrFail();
            if ($locked->status === 'delivered') {
                return $locked;
            }

            $amount = Money::toPaise($actualRupees);
            if ($amount <= 0) {
                throw new InvalidArgumentException(__('salon.amount_positive'));
            }

            $invoice = $this->invoices->create($locked->party, [
                'issue_date' => today()->toDateString(),
                'lines' => [[
                    'description' => $locked->item_desc,
                    'qty' => 1, 'rate' => Money::rupees($amount), 'gst_rate' => '0',
                ]],
            ]);
            $locked->invoice_id = $invoice->id;

            $collect = Money::toPaise($collectRupees);
            if ($collect > 0 && $invoice->duePaise() > 0) {
                $this->payments->record($locked->party, min($collect, $invoice->duePaise()), [
                    'method' => $method, 'paid_on' => today()->toDateString(),
                ], $invoice->id);
            }

            $locked->status = 'delivered';
            $locked->delivered_on = today()->toDateString();
            $locked->save();

            return $locked->refresh();
        });
    }

    public function uncollected(): \Illuminate\Database\Eloquent\Collection
    {
        return JobCard::where('status', 'ready')->with('party')->orderBy('received_on')->get();
    }
}
