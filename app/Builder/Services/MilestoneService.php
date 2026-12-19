<?php

namespace App\Builder\Services;

use App\Models\Invoice;
use App\Services\InvoiceService;
use App\Support\Money;
use App\Builder\Models\Milestone;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

class MilestoneService
{
    public function __construct(private readonly InvoiceService $invoices)
    {
    }

    public function invoiceMilestone(Milestone $milestone, string $issueDate): Invoice
    {
        return DB::transaction(function () use ($milestone, $issueDate) {
            $locked = Milestone::whereKey($milestone->getKey())->lockForUpdate()->with(['project.client'])->firstOrFail();
            if ($locked->invoice_id) {
                return $locked->invoice;
            }
            $client = $locked->project->client;
            if (! $client) {
                throw new InvalidArgumentException(__('builder.client_required'));
            }

            $invoice = $this->invoices->create($client, [
                'issue_date' => $issueDate,
                'due_date' => $locked->due_on?->toDateString(),
                'notes' => $locked->project->name,
                'lines' => [[
                    'description' => $locked->label,
                    'qty' => 1, 'rate' => Money::rupees((int) $locked->amount_paise), 'gst_rate' => (string) $locked->gst_rate,
                ]],
                'theme' => 'modern',
            ]);
            $locked->update([
                'invoice_id' => $invoice->id,
                'tds_paise' => (int) round((int) $locked->amount_paise * (float) ($locked->tds_pct ?? 0) / 100),
            ]);

            return $invoice;
        });
    }
}
