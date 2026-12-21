<?php

namespace App\Console\Commands;

use App\Models\Invoice;
use App\Models\Party;
use App\Models\RecurringInvoice;
use App\Models\Tenant;
use App\Services\InvoiceService;
use App\Tenancy\TenantContext;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Log;
use Throwable;

class GenerateRecurringInvoices extends Command
{
    protected $signature = 'invoices:generate-recurring {--dry-run : Show what would be generated}';

    protected $description = 'Generate invoices from active recurring invoice templates';

    public function handle(TenantContext $context, InvoiceService $service): int
    {
        $dry = (bool) $this->option('dry-run');
        $created = 0;

        Tenant::query()->each(function (Tenant $tenant) use ($context, $service, $dry, &$created) {
            $context->run($tenant, function () use ($service, $dry, &$created, $tenant) {
                $due = RecurringInvoice::with('party')
                    ->where('is_active', true)
                    ->whereDate('next_run_on', '<=', today())
                    ->get();

                foreach ($due as $rec) {
                    if ($rec->ends_on && $rec->ends_on->lt(today())) {
                        $rec->update(['is_active' => false, 'last_error' => null]);
                        continue;
                    }
                    $party = $rec->party;
                    if (! $party) {
                        $rec->update(['last_error' => 'Party not found']);
                        continue;
                    }
                    $payload = $rec->payload ?? [];
                    $data = [
                        'issue_date' => today()->toDateString(),
                        'due_date' => now()->addDays(15)->toDateString(),
                        'notes' => $payload['notes'] ?? ('Recurring: '.$rec->name),
                        'tax_inclusive' => (bool) ($payload['tax_inclusive'] ?? false),
                        'place_of_supply_code' => $payload['place_of_supply_code'] ?? null,
                        'reverse_charge' => (bool) ($payload['reverse_charge'] ?? false),
                        'theme' => $payload['theme'] ?? null,
                        'document_type' => Invoice::TYPE_INVOICE,
                        'lines' => $payload['lines'] ?? [],
                    ];
                    if (empty($data['lines'])) {
                        $rec->update(['last_error' => 'No invoice lines configured']);
                        continue;
                    }

                    if ($dry) {
                        $this->line("[dry-run] {$tenant->name} / {$rec->name} -> {$party->name}");
                        continue;
                    }

                    try {
                        $invoice = $service->create($party, $data);
                        $next = $rec->frequency === 'weekly' ? $rec->next_run_on->copy()->addWeek() : $rec->next_run_on->copy()->addMonth();
                        $rec->update([
                            'last_run_on' => today()->toDateString(),
                            'next_run_on' => $next->toDateString(),
                            'last_invoice_id' => $invoice->id,
                            'last_generated_at' => now(),
                            'last_error' => null,
                        ]);
                        $created++;
                    } catch (Throwable $e) {
                        Log::warning('recurring_invoice.failed', ['recurring_id' => $rec->id, 'error' => $e->getMessage()]);
                        $rec->update(['last_error' => mb_substr($e->getMessage(), 0, 500)]);
                        $this->warn("Failed {$rec->name}: {$e->getMessage()}");
                    }
                }
            });
        });

        $this->info("Recurring invoices created: {$created}");
        return self::SUCCESS;
    }
}
