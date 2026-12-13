<?php

namespace App\Events\Services;

use App\Models\Tenant;
use App\Services\Pdf\PdfRenderer;
use App\Events\Models\Booking;
use Illuminate\Support\Facades\App;

class BookingPdf
{
    public function __construct(private readonly PdfRenderer $renderer)
    {
    }

    public function render(Booking $booking, Tenant $tenant, string $locale = 'mr'): string
    {
        $original = App::getLocale();
        App::setLocale($locale);

        try {
            $booking->loadMissing(['party', 'resource', 'invoice', 'quote.lines', 'schedules.invoice']);

            return $this->renderer->render(view('pdf.events-booking', [
                'tenant' => $tenant,
                'booking' => $booking,
            ])->render());
        } finally {
            App::setLocale($original);
        }
    }
}
