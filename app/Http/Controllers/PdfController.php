<?php

namespace App\Http\Controllers;

use App\Models\Invoice;
use App\Models\Party;
use App\Services\LedgerService;
use App\Services\Pdf\PdfDocuments;
use App\Services\Pdf\PdfRenderer;
use App\Support\Money;
use App\Tenancy\TenantContext;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\URL;

class PdfController extends Controller
{
    private const LINK_DAYS = 7;

    public function invoice(Invoice $invoice, PdfDocuments $docs, TenantContext $tenants): Response|RedirectResponse
    {
        if (! PdfRenderer::available()) {
            return back()->with('error', __('messages.pdf_unavailable'));
        }

        return $this->pdf($docs->invoice($invoice, $tenants->get(), app()->getLocale()), PdfDocuments::invoiceFileName($invoice));
    }

    public function statement(Party $party, PdfDocuments $docs, TenantContext $tenants): Response|RedirectResponse
    {
        if (! PdfRenderer::available()) {
            return back()->with('error', __('messages.pdf_unavailable'));
        }

        return $this->pdf($docs->statement($party, $tenants->get(), app()->getLocale()), 'statement-' . $party->id . '-' . today()->toDateString() . '.pdf');
    }

    /** Opens WhatsApp with a Marathi message containing a 7-day signed link to the bill PDF. */
    public function shareInvoice(Invoice $invoice, TenantContext $tenants): RedirectResponse
    {
        $invoice->loadMissing('party');

        if (! PdfRenderer::available()) {
            return back()->with('error', __('messages.pdf_unavailable'));
        }
        if (! $invoice->party->phone) {
            return back()->with('error', __('messages.no_phone'));
        }

        $url = URL::temporarySignedRoute('share.invoice', now()->addDays(self::LINK_DAYS), ['invoice' => $invoice->id]);

        $text = __('messages.bill_share_text', [
            'name' => $invoice->party->name,
            'business' => $tenants->get()->name,
            'number' => $invoice->number,
            'amount' => Money::inr($invoice->total_paise),
            'url' => $url,
        ], 'mr');

        return redirect()->away('https://wa.me/' . $invoice->party->phone . '?text=' . rawurlencode($text));
    }

    public function emailInvoice(Invoice $invoice, TenantContext $tenants): RedirectResponse
    {
        $invoice->loadMissing('party');

        if (! PdfRenderer::available()) {
            return back()->with('error', __('messages.pdf_unavailable'));
        }

        $url = URL::temporarySignedRoute('share.invoice', now()->addDays(self::LINK_DAYS), ['invoice' => $invoice->id]);
        $subject = 'Invoice '.$invoice->number.' - '.$tenants->get()->name;
        $body = "Hello {$invoice->party->name},\n\nPlease find your invoice {$invoice->number} for ".Money::inr($invoice->total_paise).".\n\nView/download PDF: {$url}\n\nThank you,\n".$tenants->get()->name;
        $email = $invoice->party->email ?? '';

        return redirect()->away('mailto:'.rawurlencode($email).'?subject='.rawurlencode($subject).'&body='.rawurlencode($body));
    }

    public function shareStatement(Party $party, LedgerService $ledger, TenantContext $tenants): RedirectResponse
    {
        if (! PdfRenderer::available()) {
            return back()->with('error', __('messages.pdf_unavailable'));
        }
        if (! $party->phone) {
            return back()->with('error', __('messages.no_phone'));
        }

        $url = URL::temporarySignedRoute('share.statement', now()->addDays(self::LINK_DAYS), ['party' => $party->id]);

        $text = __('messages.statement_share_text', [
            'name' => $party->name,
            'business' => $tenants->get()->name,
            'amount' => Money::inr($ledger->balance($party)),
            'url' => $url,
        ], 'mr');

        return redirect()->away('https://wa.me/' . $party->phone . '?text=' . rawurlencode($text));
    }

    private function pdf(string $binary, string $fileName): Response
    {
        return response($binary, 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'inline; filename="' . $fileName . '"',
        ]);
    }
}
