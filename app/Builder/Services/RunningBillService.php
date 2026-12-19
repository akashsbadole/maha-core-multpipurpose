<?php

namespace App\Builder\Services;

use App\Models\Invoice;
use App\Services\InvoiceService;
use App\Support\Money;
use App\Builder\Models\Milestone;
use App\Builder\Models\RunningBill;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

class RunningBillService
{
    public function __construct(private readonly InvoiceService $invoices)
    {
    }

    public function record(Milestone $milestone, string $onDate, string|float $qtyDone, string|int|float $rupees, ?string $notes = null, string $gstRate = '0'): RunningBill
    {
        $amount = Money::toPaise($rupees);
        if ($amount <= 0) {
            throw new InvalidArgumentException(__('builder.amount_positive'));
        }

        $billed = $this->billedTotal($milestone);
        if ($billed + $amount > (int) $milestone->amount_paise) {
            throw new InvalidArgumentException(__('builder.running_bill_exceeds'));
        }

        return RunningBill::create([
            'milestone_id' => $milestone->id,
            'on_date' => $onDate,
            'qty_done' => $qtyDone,
            'amount_paise' => $amount,
            'gst_rate' => $gstRate,
            'notes' => $notes,
        ]);
    }

    public function billedTotal(Milestone $milestone): int
    {
        return (int) RunningBill::where('milestone_id', $milestone->id)->sum('amount_paise');
    }

    /** Progress 0–100 of the milestone already covered by running bills. */
    public function progressPct(Milestone $milestone): float
    {
        if ((int) $milestone->amount_paise <= 0) {
            return 0.0;
        }

        return round($this->billedTotal($milestone) * 100.0 / (int) $milestone->amount_paise, 1);
    }

    public function invoiceEntry(RunningBill $bill, string $issueDate): Invoice
    {
        return DB::transaction(function () use ($bill, $issueDate) {
            $locked = RunningBill::whereKey($bill->getKey())->lockForUpdate()
                ->with(['milestone.project.client'])->firstOrFail();
            if ($locked->invoice_id) {
                return $locked->invoice;
            }
            $client = $locked->milestone->project->client;
            if (! $client) {
                throw new InvalidArgumentException(__('builder.client_required'));
            }

            $invoice = $this->invoices->create($client, [
                'issue_date' => $issueDate,
                'due_date' => $locked->milestone->due_on?->toDateString(),
                'lines' => [[
                    'description' => $locked->milestone->label . ' — ' . __('builder.running_bill'),
                    'qty' => 1,
                    'rate' => Money::rupees((int) $locked->amount_paise),
                    'gst_rate' => (string) $locked->gst_rate,
                ]],
                'theme' => 'modern',
            ]);
            $locked->update(['invoice_id' => $invoice->id]);

            // Record TDS withheld on this running bill against the milestone.
            $tdsPct = (float) ($locked->milestone->tds_pct ?? 0);
            if ($tdsPct > 0) {
                $locked->milestone->increment('tds_paise', (int) round((int) $locked->amount_paise * $tdsPct / 100));
            }

            return $invoice;
        });
    }
}
