<?php

namespace App\Http\Controllers;

use App\Models\CreditNote;
use App\Models\Invoice;
use App\Services\CreditNoteService;
use App\Services\Pdf\PdfDocuments;
use App\Services\Pdf\PdfRenderer;
use App\Tenancy\TenantContext;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use InvalidArgumentException;

class CreditNoteController extends Controller
{
    public function index(): \Illuminate\View\View
    {
        $notes = CreditNote::with('invoice.party')->orderByDesc('issue_date')->orderByDesc('id')->paginate(30);
        return view('credit-notes.index', compact('notes'));
    }
    public function store(Request $request, Invoice $invoice, CreditNoteService $service): RedirectResponse
    {
        $data = $request->validate([
            'amount' => ['required', 'numeric', 'min:0.01'],
            'issue_date' => ['required', 'date'],
            'reason' => ['nullable', 'string', 'max:255'],
        ]);

        try {
            $service->issue($invoice, $data['amount'], $data['issue_date'], $data['reason'] ?? null);
        } catch (InvalidArgumentException $e) {
            return back()->withInput()->with('error', $e->getMessage());
        }

        return back()->with('status', __('messages.credit_note_created'));
    }

    public function pdf(CreditNote $creditNote, PdfDocuments $docs, TenantContext $tenants): Response
    {
        abort_unless(PdfRenderer::available(), 503, __('messages.pdf_unavailable'));
        $creditNote->loadMissing(['invoice.party']);
        $pdf = $docs->creditNote($creditNote, $tenants->get(), app()->getLocale());

        return response($pdf, 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'inline; filename="' . str_replace('/', '-', $creditNote->number) . '.pdf"',
        ]);
    }

    public function update(Request $request, CreditNote $creditNote): RedirectResponse
    {
        $data = $request->validate([
            'status' => ['required', 'in:issued,applied,refunded'],
            'refund_reference' => ['nullable', 'string', 'max:120'],
        ]);

        $creditNote->loadMissing('invoice.party');

        \Illuminate\Support\Facades\DB::transaction(function () use ($creditNote, $data) {
            $creditNote->update([
                'status' => $data['status'],
                'refund_reference' => $data['refund_reference'] ?? $creditNote->refund_reference,
                'refunded_at' => $data['status'] === 'refunded' ? ($creditNote->refunded_at ?? now()) : null,
            ]);

            if ($data['status'] === 'refunded' && $creditNote->invoice?->party) {
                $ref = 'credit-note:'.$creditNote->id;
                $exists = \App\Models\PayablePayment::where('reference', $ref)
                    ->where('payee_type', $creditNote->invoice->party::class)
                    ->where('payee_id', $creditNote->invoice->party_id)
                    ->exists();
                if (! $exists) {
                    \App\Models\PayablePayment::create([
                        'payee_type' => $creditNote->invoice->party::class,
                        'payee_id' => $creditNote->invoice->party_id,
                        'kind' => \App\Models\PayablePayment::KIND_REFUND,
                        'amount_paise' => (int) $creditNote->amount_paise,
                        'method' => 'cash',
                        'paid_on' => now()->toDateString(),
                        'reference' => $ref,
                        'notes' => 'Refund for credit note '.$creditNote->number.($data['refund_reference'] ? ' ('.$data['refund_reference'].')' : ''),
                    ]);
                }
            }
        });

        return back()->with('status', 'Credit note updated.');
    }
}
