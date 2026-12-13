<?php

namespace App\Services\Pdf;

use App\Models\CreditNote;
use App\Models\Invoice;
use App\Models\Party;
use App\Models\Tenant;
use App\Services\LedgerService;
use Illuminate\Support\Facades\App;

/** Builds the printable bill and account statement PDFs. */
class PdfDocuments
{
    public function __construct(
        private readonly PdfRenderer $renderer,
        private readonly LedgerService $ledger,
    ) {
    }

    public function invoice(Invoice $invoice, Tenant $tenant, string $locale): string
    {
        $original = App::getLocale();
        App::setLocale($locale);

        try {
            $invoice->loadMissing(['items', 'party']);
            if (\Illuminate\Support\Facades\Schema::hasTable('invoice_adjustments')) {
                $invoice->loadMissing('adjustments');
            }

            $html = view('pdf.invoice', [
                'tenant' => $tenant,
                'invoice' => $invoice,
                'cgst' => intdiv($invoice->tax_paise, 2),
                'sgst' => $invoice->tax_paise - intdiv($invoice->tax_paise, 2),
            ])->render();

            return $this->renderer->render($html);
        } finally {
            App::setLocale($original);
        }
    }

    public function statement(Party $party, Tenant $tenant, string $locale): string
    {
        $original = App::getLocale();
        App::setLocale($locale);

        try {
            $html = view('pdf.statement', [
                'tenant' => $tenant,
                'party' => $party,
                'statement' => $this->ledger->statement($party),
                'advance' => $this->ledger->advance($party),
                'generatedOn' => now()->timezone(config('app.timezone'))->format('d/m/Y'),
            ])->render();

            return $this->renderer->render($html);
        } finally {
            App::setLocale($original);
        }
    }

    public function creditNote(CreditNote $note, Tenant $tenant, string $locale): string
    {
        $original = App::getLocale();
        App::setLocale($locale);

        try {
            $note->loadMissing(['invoice.party', 'invoice.items']);

            return $this->renderer->render(view('pdf.credit-note', [
                'tenant' => $tenant,
                'note' => $note,
                'invoice' => $note->invoice,
            ])->render());
        } finally {
            App::setLocale($original);
        }
    }

    public static function invoiceFileName(Invoice $invoice): string
    {
        return str_replace(['/', '\\'], '-', $invoice->number) . '.pdf';
    }
}
