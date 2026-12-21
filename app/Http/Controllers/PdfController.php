<?php

namespace App\Http\Controllers;

use App\Models\Invoice;
use App\Models\InvoiceDelivery;
use App\Models\Party;
use App\Models\Payment;
use App\Services\LedgerService;
use App\Services\Pdf\PdfDocuments;
use App\Services\Pdf\PdfRenderer;
use App\Support\Money;
use App\Tenancy\TenantContext;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\URL;
use Throwable;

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

    private function profileShareGuard(TenantContext $tenants): ?RedirectResponse
    {
        $tenant = $tenants->get();
        if (! $tenant?->require_complete_profile_for_share) {
            return null;
        }
        $missing = $tenant->missingInvoiceProfileFields();
        if (empty($missing)) {
            return null;
        }

        return back()->with('error', 'Complete business profile before sharing: '.implode(', ', $missing).'.');
    }

    /** Opens WhatsApp with a Marathi message containing a 7-day signed link to the bill PDF. */
    public function shareInvoice(Invoice $invoice, TenantContext $tenants): RedirectResponse
    {
        if ($guard = $this->profileShareGuard($tenants)) {
            return $guard;
        }
        $invoice->loadMissing('party');

        if (! PdfRenderer::available()) {
            Log::warning('invoice.share_pdf_unavailable', ['invoice_id' => $invoice->id, 'tenant_id' => $tenants->id()]);
            return back()->with('error', __('messages.pdf_unavailable'));
        }
        if (! $invoice->party->phone) {
            Log::notice('invoice.share_no_phone', ['invoice_id' => $invoice->id, 'party_id' => $invoice->party_id]);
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
        if ($guard = $this->profileShareGuard($tenants)) {
            return $guard;
        }
        $invoice->loadMissing('party');

        if (! PdfRenderer::available()) {
            Log::warning('invoice.email_pdf_unavailable', ['invoice_id' => $invoice->id, 'tenant_id' => $tenants->id()]);
            return back()->with('error', __('messages.pdf_unavailable'));
        }

        $url = URL::temporarySignedRoute('share.invoice', now()->addDays(self::LINK_DAYS), ['invoice' => $invoice->id]);
        $subject = 'Invoice '.$invoice->number.' - '.$tenants->get()->name;
        $body = "Hello {$invoice->party->name},\n\nPlease find your invoice {$invoice->number} for ".Money::inr($invoice->total_paise).".\n\nView/download PDF: {$url}\n\nThank you,\n".$tenants->get()->name;
        $email = $invoice->party->email ?? '';

        return redirect()->away('mailto:'.rawurlencode($email).'?subject='.rawurlencode($subject).'&body='.rawurlencode($body));
    }

    public function sendInvoiceEmail(Request $request, Invoice $invoice, TenantContext $tenants): RedirectResponse
    {
        if ($guard = $this->profileShareGuard($tenants)) {
            return $guard;
        }
        $invoice->loadMissing('party');
        $email = trim((string) ($request->input('email') ?: $invoice->party->email));
        if ($email === '' || ! filter_var($email, FILTER_VALIDATE_EMAIL)) {
            return back()->with('error', 'Valid customer email is required.');
        }
        if (! PdfRenderer::available()) {
            Log::warning('invoice.send_pdf_unavailable', ['invoice_id' => $invoice->id, 'tenant_id' => $tenants->id()]);
            return back()->with('error', __('messages.pdf_unavailable'));
        }

        $url = URL::temporarySignedRoute('share.invoice', now()->addDays(self::LINK_DAYS), ['invoice' => $invoice->id]);
        $subject = 'Invoice '.$invoice->number.' - '.$tenants->get()->name;
        $body = "Hello {$invoice->party->name},\n\nPlease find your invoice {$invoice->number} for ".Money::inr($invoice->total_paise).".\n\nView/download PDF: {$url}\n\nThank you,\n".$tenants->get()->name;

        $delivery = InvoiceDelivery::create([
            'invoice_id' => $invoice->id,
            'user_id' => $request->user()?->id,
            'channel' => 'email',
            'recipient' => $email,
            'status' => 'pending',
            'subject' => $subject,
            'message' => $body,
        ]);

        try {
            Mail::raw($body, function ($mail) use ($email, $subject) {
                $mail->to($email)->subject($subject);
            });
            $delivery->update(['status' => 'sent', 'sent_at' => now(), 'error' => null]);
            return back()->with('status', 'Invoice email sent to '.$email.'.');
        } catch (Throwable $e) {
            Log::warning('invoice.email_send_failed', ['invoice_id' => $invoice->id, 'error' => $e->getMessage()]);
            $delivery->update(['status' => 'failed', 'error' => mb_substr($e->getMessage(), 0, 1000)]);
            return back()->with('error', 'Email failed: '.$e->getMessage());
        }
    }

    public function receipt(Payment $payment, PdfDocuments $docs, TenantContext $tenants): Response|RedirectResponse
    {
        if (! PdfRenderer::available()) {
            return back()->with('error', __('messages.pdf_unavailable'));
        }

        $payment->loadMissing('party');

        return response($docs->receipt($payment, $tenants->get(), app()->getLocale()), 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'attachment; filename="'.PdfDocuments::receiptFileName($payment).'"',
        ]);
    }

    public function shareReceipt(Payment $payment, TenantContext $tenants): RedirectResponse
    {
        if ($guard = $this->profileShareGuard($tenants)) {
            return $guard;
        }
        $payment->loadMissing('party');

        if (! PdfRenderer::available()) {
            Log::warning('receipt.share_pdf_unavailable', ['payment_id' => $payment->id, 'tenant_id' => $tenants->id()]);
            return back()->with('error', __('messages.pdf_unavailable'));
        }
        if (! $payment->party?->phone) {
            return back()->with('error', __('messages.no_phone'));
        }

        $url = URL::temporarySignedRoute('share.receipt', now()->addDays(self::LINK_DAYS), ['payment' => $payment->id]);
        $text = "Hello {$payment->party->name},\nPayment receipt from {$tenants->get()->name}.\nAmount: ".Money::inr((int) $payment->amount_paise)."\nDate: ".optional($payment->paid_on)->format('d/m/Y')."\nReceipt PDF: {$url}";

        return redirect()->away('https://wa.me/' . $payment->party->phone . '?text=' . rawurlencode($text));
    }

    public function shareStatement(Party $party, LedgerService $ledger, TenantContext $tenants): RedirectResponse
    {
        if ($guard = $this->profileShareGuard($tenants)) {
            return $guard;
        }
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
