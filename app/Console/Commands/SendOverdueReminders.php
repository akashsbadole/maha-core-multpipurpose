<?php

namespace App\Console\Commands;

use App\Models\Invoice;
use Illuminate\Console\Command;

class SendOverdueReminders extends Command
{
    protected $signature = 'reminders:overdue {--days=0 : Minimum days past due} {--export= : Optional CSV file path}';

    protected $description = 'List overdue unpaid/partial invoices for follow-up (tenant-aware data should be run in tenant context; this lists all by default)';

    public function handle(): int
    {
        $days = (int) $this->option('days');
        $cutoff = now()->subDays($days)->toDateString();

        $query = Invoice::withoutGlobalScopes()
            ->with(['party:id,name,phone,tenant_id'])
            ->whereIn('status', [Invoice::STATUS_UNPAID, Invoice::STATUS_PARTIAL])
            ->whereNotNull('due_date')
            ->whereDate('due_date', '<=', $cutoff)
            ->orderBy('due_date');

        $rows = $query->get();
        if ($rows->isEmpty()) {
            $this->info('No overdue invoices found.');
            return self::SUCCESS;
        }

        $this->table(
            ['Tenant ID', 'Invoice', 'Party', 'Phone', 'Due date', 'Due amount'],
            $rows->map(fn ($inv) => [
                $inv->tenant_id,
                $inv->number,
                $inv->party?->name,
                $inv->party?->phone,
                $inv->due_date?->toDateString(),
                number_format($inv->duePaise() / 100, 2),
            ])->all()
        );

        $export = $this->option('export');
        if ($export) {
            $fp = fopen($export, 'w');
            fputcsv($fp, ['Tenant', 'Invoice', 'Party', 'Phone', 'Due date', 'Due amount']);
            foreach ($rows as $inv) {
                fputcsv($fp, [
                    $inv->tenant?->name,
                    $inv->number,
                    $inv->party?->name,
                    $inv->party?->phone,
                    $inv->due_date?->toDateString(),
                    number_format($inv->duePaise() / 100, 2),
                ]);
            }
            fclose($fp);
            $this->info("Exported: {$export}");
        }

        $this->info('Total overdue invoices: '.$rows->count());
        return self::SUCCESS;
    }
}
