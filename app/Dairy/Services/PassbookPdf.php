<?php

namespace App\Dairy\Services;

use App\Models\Tenant;
use App\Models\Party;
use App\Services\Pdf\PdfRenderer;
use Illuminate\Support\Facades\App;

class PassbookPdf
{
    public function __construct(
        private readonly PdfRenderer $renderer,
        private readonly PassbookService $passbook,
    ) {
    }

    public function render(Party $farmer, Tenant $tenant, string $from, string $to, string $locale = 'mr'): string
    {
        $original = App::getLocale();
        App::setLocale($locale);

        try {
            $data = $this->passbook->entries($farmer, $from, $to);

            return $this->renderer->render(view('pdf.dairy-passbook', [
                'tenant' => $tenant,
                'farmer' => $farmer,
                'from' => $from,
                'to' => $to,
                'entries' => $data['entries'],
                'totalPaise' => $data['total_paise'],
            ])->render());
        } finally {
            App::setLocale($original);
        }
    }
}
