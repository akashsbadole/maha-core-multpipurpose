<?php

namespace App\Transport\Services;

use App\Models\Invoice;
use App\Models\Party;
use App\Services\InvoiceService;
use App\Services\PaymentService;
use App\Support\FinancialYear;
use App\Support\Money;
use App\Transport\Models\Lr;
use App\Transport\Models\LrSequence;
use Carbon\CarbonInterface;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

class LrService
{
    public function __construct(
        private readonly PaymentService $payments,
        private readonly InvoiceService $invoices,
    ) {
    }

    /**
     * Create an LR with a gap-free per-FY number (LR/2026-27/0001).
     *
     * @param  array<string,mixed>  $data  lr_date, trip_id?, consignor_party_id (or consignor Party),
     *                                     consignee_name, consignee_party_id?, from_place, to_place,
     *                                     goods_desc, packages, weight_kg, freight_rupees|freight_paise,
     *                                     freight_type, loading_rupees|loading_paise?, detention_*?,
     *                                     paid_now? (rupees), paid_now_method?, paid_now_on?
     */
    public function create(array $data): Lr
    {
        $consignor = $this->party($data['consignor_party_id'] ?? $data['consignor'] ?? null);
        $freightType = (string) ($data['freight_type'] ?? '');
        if (! in_array($freightType, Lr::FREIGHT_TYPES, true)) {
            throw new InvalidArgumentException('Unknown freight type.');
        }

        $lrDate = Carbon::parse($data['lr_date'] ?? today()->toDateString());
        $freightPaise = $this->paise($data, 'freight');
        $paidNowPaise = Money::toPaise($data['paid_now_paise'] ?? $data['paid_now'] ?? $data['paid_now_rupees'] ?? 0);

        return DB::transaction(function () use ($data, $consignor, $freightType, $lrDate, $freightPaise, $paidNowPaise) {
            $lr = Lr::create([
                'number' => $this->nextNumber($lrDate),
                'eway_bill_no' => $data['eway_bill_no'] ?? null,
                'lr_date' => $lrDate->toDateString(),
                'trip_id' => $data['trip_id'] ?? null,
                'consignor_party_id' => $consignor->id,
                'consignee_name' => (string) ($data['consignee_name'] ?? ''),
                'consignee_party_id' => $this->partyId($data['consignee_party_id'] ?? $data['consignee_party'] ?? null),
                'from_place' => (string) ($data['from_place'] ?? ''),
                'to_place' => (string) ($data['to_place'] ?? ''),
                'goods_desc' => (string) ($data['goods_desc'] ?? $data['goods_description'] ?? ''),
                'packages' => (int) ($data['packages'] ?? 0),
                'weight_kg' => (float) ($data['weight_kg'] ?? 0),
                'freight_paise' => $freightPaise,
                'freight_type' => $freightType,
                'loading_paise' => $this->paise($data, 'loading'),
                'detention_paise' => $this->paise($data, 'detention'),
                'gst_rate' => $data['gst_rate'] ?? '0',
                'delivered_on' => null,
                'invoice_id' => null,
            ]);

            // "Paid" freight: money taken from the consignor up front; with no
            // invoice yet it simply sits as the party's advance.
            if ($freightType === Lr::FREIGHT_PAID && $paidNowPaise > 0) {
                $this->payments->record($consignor, $paidNowPaise, [
                    'method' => (string) ($data['paid_now_method'] ?? $data['method'] ?? 'cash'),
                    'paid_on' => (string) ($data['paid_now_on'] ?? $data['paid_on'] ?? $lrDate->toDateString()),
                    'reference' => $data['paid_now_reference'] ?? $data['reference'] ?? null,
                    'notes' => $data['paid_now_notes'] ?? null,
                ]);
            }

            return $lr->refresh();
        });
    }

    /**
     * Mark delivered today. For "to_pay" freight an invoice is raised now
     * (for the consignee party if linked, else the consignor) and any amount
     * collected is recorded against that invoice first. "to_be_billed" LRs
     * get no invoice here — see BillingService::billLrs().
     */
    public function deliver(Lr $lr, string|int|float|null $collectRupees = null, ?string $method = null, ?string $deliveredOn = null): Lr
    {
        $collectPaise = $collectRupees === null ? 0 : Money::toPaise($collectRupees);

        return DB::transaction(function () use ($lr, $collectPaise, $method, $deliveredOn) {
            $locked = Lr::whereKey($lr->getKey())->lockForUpdate()->firstOrFail();

            if ($locked->isDelivered()) {
                throw new InvalidArgumentException('This LR has already been delivered.');
            }

            $locked->delivered_on = $deliveredOn ? Carbon::parse($deliveredOn)->toDateString() : today()->toDateString();

            if ($locked->freight_type === Lr::FREIGHT_TO_PAY && $locked->totalPaise() > 0 && $locked->invoice_id === null) {
                $party = $locked->consigneeParty ?? $locked->consignorParty;
                $invoice = $this->invoices->create($party, [
                    'issue_date' => $locked->delivered_on->toDateString(),
                    'notes' => 'LR ' . $locked->number,
                    'lines' => $this->freightLines($locked),
                    'theme' => 'minimal',
                ]);

                $locked->invoice_id = $invoice->id;

                if ($collectPaise > 0) {
                    $record = min($collectPaise, $invoice->fresh()->duePaise());
                    if ($record > 0) {
                        $this->payments->record($party, $record, [
                            'method' => $method ?? 'cash',
                            'paid_on' => $locked->delivered_on->toDateString(),
                        ], $invoice->id);
                    }
                }
            }

            $locked->save();

            return $locked->refresh();
        });
    }

    /** Gap-free per-tenant, per-financial-year numbering: LR/2026-27/0001 (mirrors InvoiceService). */
    private function nextNumber(CarbonInterface $date): string
    {
        $fy = FinancialYear::label($date);

        $seq = LrSequence::firstOrCreate(['fy' => $fy], ['last' => 0]);
        $seq = LrSequence::whereKey($seq->getKey())->lockForUpdate()->firstOrFail();
        $seq->last = $seq->last + 1;
        $seq->save();

        return sprintf('LR/%s/%04d', $fy, $seq->last);
    }

    /** @return array<int, array{description:string, qty:string, rate:string, gst_rate:string}> */
    private function freightLines(Lr $lr): array
    {
        $lines = [];
        foreach ([
            ['Freight', $lr->freight_paise],
            ['Loading', $lr->loading_paise],
            ['Detention', $lr->detention_paise],
        ] as [$label, $paise]) {
            if ($paise > 0) {
                $lines[] = [
                    'description' => $label . ' — LR ' . $lr->number . ' (' . $lr->from_place . ' → ' . $lr->to_place . ')',
                    'qty' => '1',
                    'rate' => Money::rupees((int) $paise),
                'gst_rate' => (string) $lr->gst_rate,
            ];
            }
        }

        return $lines;
    }

    /** @param  array<string,mixed>  $data */
    private function paise(array $data, string $field): int
    {
        if (isset($data[$field . '_paise'])) {
            return (int) $data[$field . '_paise'];
        }

        return Money::toPaise($data[$field . '_rupees'] ?? $data[$field] ?? 0);
    }

    private function party(mixed $party): Party
    {
        if ($party instanceof Party) {
            return $party;
        }
        if ($party === null || $party === '') {
            throw new InvalidArgumentException('Consignor party is required.');
        }

        return Party::whereKey((int) $party)->first()
            ?? throw new InvalidArgumentException('Consignor party not found for this business.');
    }

    private function partyId(mixed $party): ?int
    {
        if ($party instanceof Party) {
            return (int) $party->id;
        }

        return ($party === null || $party === '') ? null : (int) $party;
    }
}
