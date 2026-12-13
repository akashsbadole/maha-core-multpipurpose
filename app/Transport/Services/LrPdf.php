<?php

namespace App\Transport\Services;

use App\Models\Tenant;
use App\Services\Pdf\PdfRenderer;
use App\Transport\Models\Lr;
use Illuminate\Support\Facades\App;

class LrPdf
{
    public function __construct(private readonly PdfRenderer $renderer)
    {
    }

    public function render(Lr $lr, Tenant $tenant, string $locale): string
    {
        $original = App::getLocale();
        App::setLocale($locale);

        try {
            $lr->loadMissing(['consignorParty', 'consigneeParty', 'trip.vehicle', 'trip.driver', 'invoice']);

            $html = view('pdf.transport-lr', [
                'tenant' => $tenant,
                'lr' => $lr,
            ])->render();

            return $this->renderer->render($html);
        } finally {
            App::setLocale($original);
        }
    }

    public static function fileName(Lr $lr): string
    {
        return str_replace(['/', '\\'], '-', $lr->number) . '.pdf';
    }
}
