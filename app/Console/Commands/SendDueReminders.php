<?php

namespace App\Console\Commands;

use App\Models\Invoice;
use App\Models\Reminder;
use App\Models\Tenant;
use App\Services\ReminderService;
use App\Services\WhatsApp\WhatsAppManager;
use App\Support\Money;
use App\Tenancy\TenantContext;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Throwable;

class SendDueReminders extends Command
{
    protected $signature = 'reminders:send-due {--dry-run : List who would be reminded without sending}';

    protected $description = 'Send WhatsApp payment reminders for overdue invoices (tenants with Cloud API configured only)';

    public function handle(TenantContext $context, ReminderService $reminders, WhatsAppManager $whatsapp): int
    {
        $dry = (bool) $this->option('dry-run');
        $sent = 0;
        $failed = 0;

        Tenant::query()
            ->whereNotNull('whatsapp_phone_number_id')
            ->whereNotNull('whatsapp_token')
            ->each(function (Tenant $tenant) use ($context, $reminders, $whatsapp, $dry, &$sent, &$failed) {
                $sender = $whatsapp->forTenant($tenant);
                if ($sender === null) {
                    return;
                }

                $context->run($tenant, function () use ($tenant, $reminders, $sender, $dry, &$sent, &$failed) {
                    $groups = Invoice::overdue()
                        ->select('party_id', DB::raw('sum(total_paise - paid_paise) as due_paise'))
                        ->groupBy('party_id')
                        ->with('party')
                        ->get();

                    foreach ($groups as $group) {
                        $party = $group->party;
                        $due = (int) $group->due_paise;

                        if (! $party || ! $party->phone || $due <= 0) {
                            continue;
                        }

                        $recent = Reminder::where('party_id', $party->id)
                            ->whereIn('status', [Reminder::STATUS_SENT, Reminder::STATUS_OPENED])
                            ->where('created_at', '>=', now()->subDays(3))
                            ->exists();
                        if ($recent) {
                            continue;
                        }

                        $message = $reminders->message($tenant, $party, $due);

                        if ($dry) {
                            $this->line("[dry-run] {$tenant->name} → {$party->name} ({$party->phone}) " . Money::inr($due));
                            continue;
                        }

                        try {
                            $sender->sendPaymentReminder($party->phone, $party->name, $tenant->name, Money::inr($due));
                            Reminder::create([
                                'party_id' => $party->id, 'channel' => 'whatsapp_api', 'message' => $message,
                                'status' => Reminder::STATUS_SENT, 'sent_at' => now(),
                            ]);
                            $sent++;
                        } catch (Throwable $e) {
                            Reminder::create([
                                'party_id' => $party->id, 'channel' => 'whatsapp_api', 'message' => $message,
                                'status' => Reminder::STATUS_FAILED, 'error' => mb_substr($e->getMessage(), 0, 500),
                            ]);
                            $failed++;
                        }
                    }
                });
            });

        $this->info("Reminders sent: {$sent}, failed: {$failed}");

        return self::SUCCESS;
    }
}
