<?php

namespace App\Services\Pdf;

use App\Models\CreditNote;
use App\Models\Invoice;
use App\Models\Party;
use App\Models\Payment;
use App\Models\Tenant;
use App\Services\LedgerService;
use App\Support\InvoiceThemeConfig;
use App\Support\Money;
use Illuminate\Support\Facades\App;
use Illuminate\Support\Facades\Schema;

/** Builds the printable bill and account statement PDFs. */
class PdfDocuments
{
    public function __construct(
        private readonly PdfRenderer $renderer,
        private readonly LedgerService $ledger,
    ) {}

    public function invoice(Invoice $invoice, Tenant $tenant, string $locale): string
    {
        $original = App::getLocale();
        App::setLocale($locale);

        try {
            $invoice->loadMissing(['items', 'party', 'creditNotes']);
            if (Schema::hasTable('invoice_adjustments')) {
                $invoice->loadMissing('adjustments');
            }

            $theme = $invoice->theme ?? ($tenant->business_type === 'driving_school' ? 'driving-school' : 'default');
            $bladeThemes = ['composition', 'driving-school'];

            if (in_array($theme, $bladeThemes, true)) {
                $labels = InvoiceThemeConfig::all($tenant, $theme);
                if (filled($tenant?->bank_details)) $labels['bank_details'] = $tenant->bank_details;
                if (filled($tenant?->signatory_name)) $labels['signatory_name'] = $tenant->signatory_name;
                $amountInWords = filled($labels['amount_in_words'] ?? null)
                    ? $labels['amount_in_words']
                    : Money::inWords((int) $invoice->total_paise);

                $logoPath = filled($tenant->logo) ? storage_path('app/public/'.$tenant->logo) : null;

                $html = view('invoices.themes.'.$theme, [
                    'tenant' => $tenant,
                    'invoice' => $invoice,
                    'labels' => $labels,
                    'amountInWords' => $amountInWords,
                    'logoPath' => $logoPath,
                    'pdf' => true,
                ])->render();
            } else {
                $html = view('pdf.invoice', [
                    'tenant' => $tenant,
                    'invoice' => $invoice,
                    'theme' => $theme,
                ])->render();
            }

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

    public function receipt(Payment $payment, Tenant $tenant, string $locale): string
    {
        $original = App::getLocale();
        App::setLocale($locale);

        try {
            $payment->loadMissing(['party', 'allocations.invoice']);
            $html = view('pdf.receipt', [
                'tenant' => $tenant,
                'payment' => $payment,
                'party' => $payment->party,
                'allocations' => $payment->allocations,
                'generatedOn' => now()->timezone(config('app.timezone'))->format('d/m/Y'),
            ])->render();

            return $this->renderer->render($html);
        } finally {
            App::setLocale($original);
        }
    }

    public static function invoiceFileName(Invoice $invoice): string
    {
        return str_replace(['/', '\\'], '-', $invoice->number).'.pdf';
    }

    public static function receiptFileName(Payment $payment): string
    {
        return 'receipt-'.$payment->id.'.pdf';
    }
}

