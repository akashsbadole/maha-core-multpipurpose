<?php

namespace App\Http\Controllers;

use App\Models\Invoice;
use App\Models\Party;
use App\Models\Payment;
use App\Services\LedgerService;
use App\Support\DateInput;
use App\Support\Money;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Illuminate\View\View;

class ReportsController extends Controller
{
    public function outstanding(Request $request): View|StreamedResponse
    {
        $q = trim((string) $request->query('q', ''));
        $onlyOverdue = $request->boolean('overdue');

        $query = Invoice::with('party')
            ->whereIn('status', [Invoice::STATUS_UNPAID, Invoice::STATUS_PARTIAL])->where(fn($q)=>$q->where('document_type','invoice')->orWhereNull('document_type'))
            ->when($onlyOverdue, fn ($qq) => $qq->overdue())
            ->when($q !== '', function ($qq) use ($q) {
                $like = '%'.addcslashes($q, '%_\\').'%';
                $qq->where(fn ($w) => $w->where('number', 'like', $like)->orWhereHas('party', fn ($p) => $p->where('name', 'like', $like)));
            })
            ->orderByRaw('due_date is null, due_date asc')
            ->orderByDesc('id');

        if ($request->query('export') === 'csv') {
            return $this->csv('outstanding-invoices.csv', [
                'Invoice', 'Party', 'Issue Date', 'Due Date', 'Status', 'Total', 'Paid', 'Due'
            ], function () use ($query) {
                foreach ($query->cursor() as $inv) {
                    yield [
                        $inv->number,
                        $inv->party?->name,
                        $inv->issue_date?->toDateString(),
                        $inv->due_date?->toDateString(),
                        $inv->status,
                        Money::fromPaise($inv->total_paise),
                        Money::fromPaise($inv->paid_paise),
                        Money::fromPaise($inv->duePaise()),
                    ];
                }
            });
        }

        $invoices = $query->paginate(30)->withQueryString();
        $totals = [
            'count' => (clone $query)->count(),
            'total_paise' => (int) (clone $query)->sum('total_paise'),
            'paid_paise' => (int) (clone $query)->sum('paid_paise'),
            'due_paise' => (int) (clone $query)->selectRaw('COALESCE(SUM(total_paise - paid_paise),0) as due')->value('due'),
        ];

        $today = today();
        $base = Invoice::whereIn('status', [Invoice::STATUS_UNPAID, Invoice::STATUS_PARTIAL]);
        $aging = [
            'due_today' => (int) (clone $base)->whereDate('due_date', $today)->selectRaw('COALESCE(SUM(total_paise-paid_paise),0) as d')->value('d'),
            'upcoming_7' => (int) (clone $base)->whereDate('due_date', '>', $today)->whereDate('due_date', '<=', $today->copy()->addDays(7))->selectRaw('COALESCE(SUM(total_paise-paid_paise),0) as d')->value('d'),
            'overdue_1_7' => (int) (clone $base)->whereDate('due_date', '<', $today)->whereDate('due_date', '>=', $today->copy()->subDays(7))->selectRaw('COALESCE(SUM(total_paise-paid_paise),0) as d')->value('d'),
            'overdue_8_30' => (int) (clone $base)->whereDate('due_date', '<', $today->copy()->subDays(7))->whereDate('due_date', '>=', $today->copy()->subDays(30))->selectRaw('COALESCE(SUM(total_paise-paid_paise),0) as d')->value('d'),
            'overdue_31_60' => (int) (clone $base)->whereDate('due_date', '<', $today->copy()->subDays(30))->whereDate('due_date', '>=', $today->copy()->subDays(60))->selectRaw('COALESCE(SUM(total_paise-paid_paise),0) as d')->value('d'),
            'overdue_60_plus' => (int) (clone $base)->whereDate('due_date', '<', $today->copy()->subDays(60))->selectRaw('COALESCE(SUM(total_paise-paid_paise),0) as d')->value('d'),
            'no_due_date' => (int) (clone $base)->whereNull('due_date')->selectRaw('COALESCE(SUM(total_paise-paid_paise),0) as d')->value('d'),
        ];

        return view('reports.outstanding', compact('invoices', 'totals', 'q', 'onlyOverdue', 'aging'));
    }

    public function sales(Request $request): View|StreamedResponse
    {
        $from = DateInput::pastOrToday($request->query('from'), now()->startOfMonth()->toDateString());
        $to = DateInput::pastOrToday($request->query('to'), today()->toDateString());
        if ($from > $to) { [$from, $to] = [$to, $from]; }

        $invoiceQuery = Invoice::with('party')
            ->whereBetween('issue_date', [$from, $to])
            ->where('status', '!=', Invoice::STATUS_VOID)->where(fn($q)=>$q->where('document_type','invoice')->orWhereNull('document_type'))
            ->orderBy('issue_date')->orderBy('id');

        $paymentQuery = Payment::with('party')
            ->whereBetween('paid_on', [$from, $to])
            ->orderBy('paid_on')->orderBy('id');

        if ($request->query('export') === 'invoices_csv') {
            return $this->csv("sales-invoices-{$from}-to-{$to}.csv", [
                'Invoice', 'Party', 'Issue Date', 'Status', 'Subtotal', 'Tax', 'CGST', 'SGST', 'IGST', 'Total', 'Paid', 'Due'
            ], function () use ($invoiceQuery) {
                foreach ($invoiceQuery->cursor() as $inv) {
                    yield [
                        $inv->number, $inv->party?->name, $inv->issue_date?->toDateString(), $inv->status,
                        Money::fromPaise($inv->subtotal_paise), Money::fromPaise($inv->tax_paise),
                        Money::fromPaise($inv->cgst_paise), Money::fromPaise($inv->sgst_paise), Money::fromPaise($inv->igst_paise),
                        Money::fromPaise($inv->total_paise), Money::fromPaise($inv->paid_paise), Money::fromPaise($inv->duePaise()),
                    ];
                }
            });
        }

        if ($request->query('export') === 'payments_csv') {
            return $this->csv("payments-{$from}-to-{$to}.csv", [
                'Date', 'Party', 'Amount', 'Method', 'Reference', 'Notes'
            ], function () use ($paymentQuery) {
                foreach ($paymentQuery->cursor() as $p) {
                    yield [
                        $p->paid_on?->toDateString(), $p->party?->name, Money::fromPaise($p->amount_paise),
                        $p->method, $p->reference, $p->notes,
                    ];
                }
            });
        }

        $summary = [
            'invoice_count' => (clone $invoiceQuery)->count(),
            'subtotal_paise' => (int) (clone $invoiceQuery)->sum('subtotal_paise'),
            'tax_paise' => (int) (clone $invoiceQuery)->sum('tax_paise'),
            'cgst_paise' => (int) (clone $invoiceQuery)->sum('cgst_paise'),
            'sgst_paise' => (int) (clone $invoiceQuery)->sum('sgst_paise'),
            'igst_paise' => (int) (clone $invoiceQuery)->sum('igst_paise'),
            'total_paise' => (int) (clone $invoiceQuery)->sum('total_paise'),
            'paid_paise' => (int) (clone $invoiceQuery)->sum('paid_paise'),
            'collected_paise' => (int) (clone $paymentQuery)->sum('amount_paise'),
            'payment_count' => (clone $paymentQuery)->count(),
        ];
        $summary['due_paise'] = $summary['total_paise'] - $summary['paid_paise'];

        $invoices = $invoiceQuery->limit(200)->get();
        $payments = $paymentQuery->limit(200)->get();

        return view('reports.sales', compact('from', 'to', 'summary', 'invoices', 'payments'));
    }

    public function partyLedger(Request $request, LedgerService $ledger): View|StreamedResponse
    {
        $partyId = $request->integer('party_id');
        $party = $partyId ? Party::find($partyId) : null;
        $parties = Party::orderBy('name')->get(['id', 'name']);

        $statement = null;
        if ($party) {
            $statement = $ledger->statement($party);
        }

        if ($party && $request->query('export') === 'csv') {
            $rows = $statement['rows'] ?? [];
            $name = preg_replace('/[^A-Za-z0-9._-]+/', '-', $party->name);
            return $this->csv("ledger-{$name}.csv", [
                'Date', 'Type', 'Reference', 'Debit', 'Credit', 'Balance'
            ], function () use ($rows) {
                foreach ($rows as $row) {
                    yield [
                        $row['date'] ?? '',
                        $row['type'] ?? '',
                        $row['reference'] ?? '',
                        ($row['debit_paise'] ?? 0) > 0 ? Money::fromPaise($row['debit_paise']) : '',
                        ($row['credit_paise'] ?? 0) > 0 ? Money::fromPaise($row['credit_paise']) : '',
                        Money::fromPaise($row['balance_paise'] ?? 0),
                    ];
                }
            });
        }

        return view('reports.party-ledger', compact('parties', 'party', 'statement'));
    }

    private function csv(string $filename, array $headings, callable $rows): StreamedResponse
    {
        return response()->streamDownload(function () use ($headings, $rows) {
            $out = fopen('php://output', 'w');
            fputcsv($out, $headings);
            foreach ($rows() as $row) {
                fputcsv($out, $row);
            }
            fclose($out);
        }, $filename, [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }
}
