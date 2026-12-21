<?php

namespace App\Http\Controllers;

use App\Models\Invoice;
use App\Models\Party;
use App\Models\Tenant;
use App\Services\Pdf\PdfDocuments;
use App\Services\Pdf\PdfRenderer;
use App\Tenancy\TenantContext;
use Illuminate\Http\Response;

/**
 * Customer-facing PDF links. These routes sit behind Laravel's `signed` middleware (an expiring HMAC of the URL),
 * so only someone holding a link the business generated can open it. There is no login, so the tenant is
 * resolved from the record itself and then the normal tenant scope is applied for rendering.
 */
class PublicShareController extends Controller
{
    public function invoice(int $invoice, PdfDocuments $docs, TenantContext $context): Response
    {
        abort_unless(PdfRenderer::available(), 503);

        $row = Invoice::withoutGlobalScopes()->findOrFail($invoice);
        $tenant = Tenant::findOrFail($row->tenant_id);

        $pdf = $context->run($tenant, fn () => $docs->invoice(Invoice::findOrFail($row->id), $tenant, 'mr'));

        return $this->pdf($pdf, PdfDocuments::invoiceFileName($row));
    }

    public function statement(int $party, PdfDocuments $docs, TenantContext $context): Response
    {
        abort_unless(PdfRenderer::available(), 503);

        $row = Party::withoutGlobalScopes()->findOrFail($party);
        $tenant = Tenant::findOrFail($row->tenant_id);

        $pdf = $context->run($tenant, fn () => $docs->statement(Party::findOrFail($row->id), $tenant, 'mr'));

        return $this->pdf($pdf, 'statement-' . $row->id . '.pdf');
    }

    public function receipt(int $payment, PdfDocuments $docs, TenantContext $context): Response
    {
        abort_unless(PdfRenderer::available(), 503);

        $row = \App\Models\Payment::withoutGlobalScopes()->findOrFail($payment);
        $tenant = Tenant::findOrFail($row->tenant_id);

        $pdf = $context->run($tenant, fn () => $docs->receipt(\App\Models\Payment::findOrFail($row->id), $tenant, 'mr'));

        return $this->pdf($pdf, PdfDocuments::receiptFileName($row));
    }

    /** Generic signed documents: dairy passbook (party id) and events booking confirmation. */
    public function document(string $kind, int $id, TenantContext $context): Response
    {
        abort_unless(PdfRenderer::available(), 503);

        return match ($kind) {
            'passbook' => $this->passbook($id, $context),
            'booking-confirmation' => $this->bookingConfirmation($id, $context),
            default => abort(404),
        };
    }

    private function passbook(int $partyId, TenantContext $context): Response
    {
        $row = Party::withoutGlobalScopes()->findOrFail($partyId);
        $tenant = Tenant::findOrFail($row->tenant_id);
        $from = (string) request()->query('from', today()->startOfMonth()->toDateString());
        $to = (string) request()->query('to', today()->toDateString());
        // Clamp absurd ranges so a shared link cannot force a huge render.
        try {
            $fromDate = \Illuminate\Support\Carbon::parse($from);
            $toDate = \Illuminate\Support\Carbon::parse($to);
        } catch (\Throwable) {
            abort(404);
        }
        if ($toDate->diffInDays($fromDate) > 366) {
            $fromDate = $toDate->copy()->subDays(366);
            $from = $fromDate->toDateString();
        }

        $pdf = $context->run($tenant, fn () => app(\App\Dairy\Services\PassbookPdf::class)
            ->render(Party::findOrFail($row->id), $tenant, $from, $to, 'mr'));

        return $this->pdf($pdf, 'passbook-' . $row->id . '.pdf');
    }

    private function bookingConfirmation(int $bookingId, TenantContext $context): Response
    {
        $row = \App\Events\Models\Booking::withoutGlobalScopes()->findOrFail($bookingId);
        $tenant = Tenant::findOrFail($row->tenant_id);

        $pdf = $context->run($tenant, fn () => app(\App\Events\Services\BookingPdf::class)
            ->render(\App\Events\Models\Booking::findOrFail($row->id), $tenant, 'mr'));

        return $this->pdf($pdf, 'booking-' . $row->id . '.pdf');
    }

    private function pdf(string $binary, string $fileName): Response
    {
        return response($binary, 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'inline; filename="' . $fileName . '"',
            'Cache-Control' => 'private, no-store',
            'X-Robots-Tag' => 'noindex, nofollow',
        ]);
    }
}
