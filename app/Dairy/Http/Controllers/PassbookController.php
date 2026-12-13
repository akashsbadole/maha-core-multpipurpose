<?php

namespace App\Dairy\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Services\Pdf\PdfRenderer;
use App\Support\WhatsAppLink;
use App\Dairy\Models\Farmer;
use App\Dairy\Services\PassbookPdf;
use App\Dairy\Services\PassbookService;
use App\Tenancy\TenantContext;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Routing\UrlGenerator;
use Illuminate\View\View;

class PassbookController extends Controller
{
    public function __construct(private readonly PassbookService $passbook)
    {
    }

    public function index(Request $request): View
    {
        $farmerId = (int) $request->query('farmer_id', 0);
        $from = (string) $request->query('from', today()->startOfMonth()->toDateString());
        $to = (string) $request->query('to', today()->toDateString());
        $farmer = $farmerId > 0 ? Farmer::with('party')->find($farmerId) : null;

        $data = ['entries' => [], 'total_paise' => 0];
        $waLink = null;
        $shareLink = null;
        if ($farmer) {
            $data = $this->passbook->entries($farmer->party, $from, $to);
            $waLink = WhatsAppLink::to($farmer->party->phone, __('dairy.passbook_msg', [], 'mr'));
            $shareLink = \Illuminate\Support\Facades\URL::temporarySignedRoute('share.doc', now()->addDays(7), [
                'kind' => 'passbook', 'id' => $farmer->party_id, 'from' => $from, 'to' => $to,
            ]);
        }

        return view('dairy.passbook.index', [
            'farmers' => Farmer::with('party')->orderBy('code')->get(),
            'farmer' => $farmer,
            'from' => $from, 'to' => $to,
            'entries' => $data['entries'],
            'totalPaise' => $data['total_paise'],
            'waLink' => $waLink,
            'shareLink' => $shareLink,
        ]);
    }

    public function pdf(Farmer $farmer, Request $request, PassbookPdf $pdf, TenantContext $tenants): Response
    {
        abort_unless(PdfRenderer::available(), 503, __('messages.pdf_unavailable'));
        $from = (string) $request->query('from', today()->startOfMonth()->toDateString());
        $to = (string) $request->query('to', today()->toDateString());

        return response($pdf->render($farmer->party, $tenants->get(), $from, $to, app()->getLocale()), 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'inline; filename="passbook-' . $farmer->code . '.pdf"',
        ]);
    }
}
