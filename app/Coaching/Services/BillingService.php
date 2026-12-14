<?php

namespace App\Coaching\Services;

use App\Models\Party;
use App\Services\InvoiceService;
use App\Coaching\Models\Batch;
use App\Coaching\Models\CoachingBill;
use App\Coaching\Models\Enrollment;
use App\Coaching\Support\ProRata;
use App\Support\Money;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

class BillingService
{
    public function __construct(private readonly InvoiceService $invoices)
    {
    }

    /**
     * One invoice per guardian for the period (siblings share one ledger),
     * re-runnable safely: already-billed guardians are skipped and a unique
     * index backs that up.
     *
     * @return array{created:int, already_billed:int, skipped:int, total_paise:int}
     */
    public function generateMonthly(string $period, ?string $issueDate = null): array
    {
        $issueDate ??= CarbonImmutable::createFromFormat('Y-m-d', $period . '-01')->toDateString();

        return DB::transaction(function () use ($period, $issueDate) {
            $result = ['created' => 0, 'already_billed' => 0, 'skipped' => 0, 'total_paise' => 0];
            $billed = CoachingBill::where('period', $period)->pluck('party_id')->flip();

            $enrollments = Enrollment::activeForPeriod($period)
                ->with(['student.party', 'batch'])
                ->orderBy('id')->get();

            $byParty = $enrollments->groupBy(fn (Enrollment $e) => $e->student?->party_id);

            foreach ($byParty as $partyId => $group) {
                if ($partyId === null || $partyId === '') {
                    $result['skipped']++;
                    continue;
                }
                if ($billed->has((int) $partyId)) {
                    $result['already_billed']++;
                    continue;
                }

                $party = $group->first()->student->party;
                $lines = [];
                $discountPaise = 0;
                $dueDate = null;
                foreach ($group as $enrollment) {
                    $fee = ProRata::feeFor(
                        (int) $enrollment->batch->fee_paise,
                        $period,
                        $enrollment->joined_on->toDateString(),
                        $enrollment->ended_on?->toDateString(),
                    );
                    if ($fee <= 0) {
                        continue;
                    }
                    $lines[] = [
                        'description' => $enrollment->student->name . ' — ' . $enrollment->batch->name . ' (' . $period . ')',
                        'qty' => 1,
                        'rate' => Money::rupees($fee),
                        'gst_rate' => number_format((float) ($enrollment->batch->gst_rate ?? 0), 2, '.', ''),
                    ];
                    $discountPaise += (int) $enrollment->discount_paise;
                    if ($dueDate === null && $enrollment->fee_due_day) {
                        $dueDate = $this->dueDateFor($period, (int) $enrollment->fee_due_day);
                    }
                }
                if ($lines === []) {
                    $result['skipped']++;
                    continue;
                }

                $grossPaise = \App\Support\InvoiceCalculator::calculate($lines)['total_paise'];
                $scholarshipPaise = min($discountPaise, $grossPaise);

                $invoice = $this->invoices->create($party, [
                    'issue_date' => $issueDate,
                    'due_date' => $dueDate,
                    'notes' => $period,
                    'lines' => $lines,
                ] + ($scholarshipPaise > 0 ? [
                    'adjustment_paise' => -$scholarshipPaise,
                    'adjustment_reason' => 'scholarship',
                ] : []));

                CoachingBill::create(['party_id' => $party->id, 'period' => $period, 'invoice_id' => $invoice->id]);
                $result['created']++;
                $result['total_paise'] += $invoice->total_paise;
            }

            return $result;
        });
    }

    /** Manual instalment with an explicit due date (custom fee dates). */
    public function chargeInstalment(Party $party, string|int|float $rupees, string $dueDate, string $description, string $issueDate): \App\Models\Invoice
    {
        $amount = Money::toPaise($rupees);
        if ($amount <= 0) {
            throw new InvalidArgumentException('Amount must be positive.');
        }

        return $this->invoices->create($party, [
            'issue_date' => $issueDate,
            'due_date' => $dueDate,
            'notes' => $description,
            'lines' => [['description' => $description, 'qty' => 1, 'rate' => Money::rupees($amount), 'gst_rate' => '0']],
        ]);
    }

    private function dueDateFor(string $period, int $day): string
    {
        $start = CarbonImmutable::createFromFormat('Y-m-d', $period . '-01');

        return $start->setDay(min($day, $start->daysInMonth))->toDateString();
    }
}
