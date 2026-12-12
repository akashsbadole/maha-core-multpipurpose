<?php

namespace App\Society\Services;

use App\Services\InvoiceService;
use App\Society\Models\BillRun;
use App\Society\Models\ChargeHead;
use App\Society\Models\Flat;
use App\Society\Models\MaintenanceBill;
use App\Society\Support\ChargeLines;
use App\Society\Support\Period;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

class BillingService
{
    public function __construct(private readonly InvoiceService $invoices)
    {
    }

    /**
     * Create one maintenance invoice per flat that has a member and has not yet been billed for
     * this period. Safe to run again for the same month: already-billed flats are skipped, and a
     * unique index backs that up at the database level.
     *
     * @param  array<int,string>  $monthNames  month number => name, for the invoice line text
     * @return array{created:int, already_billed:int, no_member:int, no_charges:int, missing_area:array<int,string>, total_paise:int}
     */
    public function generate(string $period, string $issueDate, ?string $dueDate, array $monthNames): array
    {
        $periodLabel = Period::label($period, $monthNames);

        $heads = ChargeHead::where('active', true)->orderBy('id')->get()
            ->map(fn (ChargeHead $h) => [
                'name' => $h->name, 'calc_type' => $h->calc_type,
                'amount_paise' => $h->amount_paise, 'gst_rate' => $h->gst_rate,
            ])->all();

        if ($heads === []) {
            throw new InvalidArgumentException('No active charge heads.');
        }

        return DB::transaction(function () use ($period, $periodLabel, $issueDate, $dueDate, $heads) {
            $result = ['created' => 0, 'already_billed' => 0, 'no_member' => 0, 'no_charges' => 0, 'missing_area' => [], 'total_paise' => 0];

            $run = BillRun::create(['period' => $period]);
            $billed = MaintenanceBill::where('period', $period)->pluck('flat_id')->flip();

            foreach (Flat::ordered()->with('party')->get() as $flat) {
                if ($flat->party === null) {
                    $result['no_member']++;
                    continue;
                }
                if ($billed->has($flat->id)) {
                    $result['already_billed']++;
                    continue;
                }

                $built = ChargeLines::build($heads, $flat->area_sqft, $periodLabel);

                if ($built['skipped_heads'] !== [] && ! in_array($flat->label, $result['missing_area'], true)) {
                    $result['missing_area'][] = $flat->label;
                }
                if ($built['lines'] === []) {
                    $result['no_charges']++;
                    continue;
                }

                $invoice = $this->invoices->create($flat->party, [
                    'issue_date' => $issueDate,
                    'due_date' => $dueDate,
                    'notes' => $flat->label . ' · ' . $periodLabel,
                    'lines' => $built['lines'],
                ]);

                MaintenanceBill::create([
                    'bill_run_id' => $run->id, 'flat_id' => $flat->id,
                    'invoice_id' => $invoice->id, 'period' => $period,
                ]);

                $result['created']++;
                $result['total_paise'] += $invoice->total_paise;
            }

            $run->update([
                'created_count' => $result['created'],
                'skipped_count' => $result['already_billed'] + $result['no_member'] + $result['no_charges'],
                'total_paise' => $result['total_paise'],
            ]);

            return $result;
        });
    }
}
