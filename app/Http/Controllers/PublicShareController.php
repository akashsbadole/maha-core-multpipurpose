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
