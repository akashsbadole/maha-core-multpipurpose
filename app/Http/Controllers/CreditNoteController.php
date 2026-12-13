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
}
