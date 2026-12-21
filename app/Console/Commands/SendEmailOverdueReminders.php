<?php

namespace App\Console\Commands;

use App\Models\Invoice;
use App\Models\Reminder;
use App\Models\Tenant;
use App\Services\ReminderService;
use App\Support\Money;
use App\Tenancy\TenantContext;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Throwable;

class SendEmailOverdueReminders extends Command
{
    protected $signature = 'reminders:send-email-due {--dry-run : List who would be emailed without sending}';

    protected $description = 'Send email payment reminders for overdue invoices (parties with email address)';

    public function handle(TenantContext $context, ReminderService $reminders): int
    {
        $dry = (bool) $this->option('dry-run');
        $sent = 0;
        $failed = 0;

        Tenant::query()->each(function (Tenant $tenant) use ($context, $reminders, $dry, &$sent, &$failed) {
            $context->run($tenant, function () use ($tenant, $reminders, $dry, &$sent, &$failed) {
                $groups = Invoice::overdue()
                    ->select('party_id', DB::raw('sum(total_paise - paid_paise) as due_paise'))
                    ->groupBy('party_id')
                    ->with('party')
                    ->get();

                foreach ($groups as $group) {
                    $party = $group->party;
                    $due = (int) $group->due_paise;
                    if (! $party || ! $party->email || $due <= 0) {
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
                    $subject = 'Payment reminder from '.$tenant->name;

                    if ($dry) {
                        $this->line("[dry-run] {$tenant->name} -> {$party->name} ({$party->email}) ".Money::inr($due));
                        continue;
                    }

                    try {
                        Mail::raw($message, function ($mail) use ($party, $subject) {
                            $mail->to($party->email)->subject($subject);
                        });
                        Reminder::create([
                            'party_id' => $party->id,
                            'channel' => 'email',
                            'message' => $message,
                            'status' => Reminder::STATUS_SENT,
                            'sent_at' => now(),
                        ]);
                        $sent++;
                    } catch (Throwable $e) {
                        Log::warning('reminder.email_failed', ['party_id' => $party->id, 'error' => $e->getMessage()]);
                        Reminder::create([
                            'party_id' => $party->id,
                            'channel' => 'email',
                            'message' => $message,
                            'status' => Reminder::STATUS_FAILED,
                            'error' => mb_substr($e->getMessage(), 0, 500),
                        ]);
                        $failed++;
                    }
                }
            });
        });

        $this->info("Email reminders sent: {$sent}, failed: {$failed}");
        return self::SUCCESS;
    }
}
