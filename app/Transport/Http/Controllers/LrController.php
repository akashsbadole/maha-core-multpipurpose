<?php

namespace App\Transport\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Models\Party;
use App\Services\Pdf\PdfRenderer;
use App\Tenancy\TenantContext;
use App\Transport\Models\Lr;
use App\Transport\Models\Trip;
use App\Transport\Services\LrPdf;
use App\Transport\Services\LrService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use InvalidArgumentException;

class LrController extends Controller
{
    public function index(Request $request): View
    {
        $q = trim((string) $request->query('q', ''));

        $lrs = Lr::with(['consignorParty', 'trip.vehicle', 'invoice'])
            ->when($q !== '', fn ($query) => $query->where(fn ($query) => $query
                ->where('number', 'like', '%' . $q . '%')
                ->orWhere('consignee_name', 'like', '%' . $q . '%')
                ->orWhere('from_place', 'like', '%' . $q . '%')
                ->orWhere('to_place', 'like', '%' . $q . '%')))
            ->orderByDesc('lr_date')->orderByDesc('id')
            ->paginate(50)
            ->withQueryString();

        return view('transport.lrs.index', ['lrs' => $lrs, 'q' => $q]);
    }

    public function create(Request $request): View
    {
        return view('transport.lrs.create', [
            'parties' => $this->parties(),
            'trips' => Trip::with('vehicle')->orderByDesc('started_on')->orderByDesc('id')->get(),
            'tripId' => $request->query('trip_id'),
        ]);
    }

    public function store(Request $request, LrService $service): RedirectResponse
    {
        $data = $this->validated($request);

        try {
            $lr = $service->create($data);
        } catch (InvalidArgumentException $e) {
            return back()->withInput()->with('error', $e->getMessage());
        }

        return redirect()->route('transport.lrs.show', $lr)->with('status', __('messages.saved'));
    }

    public function show(Lr $lr): View
    {
        $lr->load(['consignorParty', 'consigneeParty', 'trip.vehicle', 'trip.driver', 'invoice']);

        $balance = $lr->consignorParty ? (int) Party::withBalance()->whereKey($lr->consignorParty->id)->value('balance_paise') : 0;

        return view('transport.lrs.show', [
            'lr' => $lr,
            'balance' => $balance,
        ]);
    }

    public function deliver(Request $request, Lr $lr, LrService $service): RedirectResponse
    {
        $data = $request->validate([
            'collect_rupees' => ['nullable', 'numeric', 'min:0'],
            'method' => ['nullable', Rule::in(['cash', 'upi', 'bank', 'cheque'])],
        ]);

        try {
            $service->deliver($lr, $data['collect_rupees'] ?? null, $data['method'] ?? null);
        } catch (InvalidArgumentException) {
            return back()->withInput()->with('error', __('transport.lr_already_delivered'));
        }

        return redirect()->route('transport.lrs.show', $lr)->with('status', __('messages.saved'));
    }

    public function pod(Request $request, Lr $lr): RedirectResponse
    {
        $data = $request->validate([
            'pod_photo' => ['required', 'image', 'mimes:jpeg,png,jpg,webp', 'max:10240'],
        ]);

        $path = $request->file('pod_photo')->store('transport/pod', 'local');
        $lr->update(['pod_photo_path' => $path]);

        return back()->with('status', __('transport.pod_uploaded'));
    }

    public function podDownload(Lr $lr): \Symfony\Component\HttpFoundation\BinaryFileResponse
    {
        abort_unless($lr->pod_photo_path && \Illuminate\Support\Facades\Storage::disk('local')->exists($lr->pod_photo_path), 404);

        return response()->download(\Illuminate\Support\Facades\Storage::disk('local')->path($lr->pod_photo_path));
    }

    public function pdf(Lr $lr, LrPdf $pdf, TenantContext $tenants): Response
    {
        abort_unless(PdfRenderer::available(), 503, __('messages.pdf_unavailable'));

        return response($pdf->render($lr, $tenants->get(), app()->getLocale()), 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'inline; filename="' . LrPdf::fileName($lr) . '"',
        ]);
    }

    private function parties()
    {
        return Party::orderBy('name')->get(['id', 'name', 'phone']);
    }

    /** @return array<string,mixed> */
    private function validated(Request $request): array
    {
        $tenantId = app(TenantContext::class)->id();

        return $request->validate([
            'lr_date' => ['required', 'date'],
            'trip_id' => ['nullable', 'integer', Rule::exists('transport_trips', 'id')->where('tenant_id', $tenantId)],
            'consignor_party_id' => ['required', 'integer', Rule::exists('parties', 'id')->where('tenant_id', $tenantId)],
            'consignee_name' => ['required', 'string', 'max:150'],
            'consignee_party_id' => ['nullable', 'integer', Rule::exists('parties', 'id')->where('tenant_id', $tenantId)],
            'from_place' => ['required', 'string', 'max:100'],
            'to_place' => ['required', 'string', 'max:100'],
            'goods_desc' => ['required', 'string', 'max:255'],
            'packages' => ['required', 'integer', 'min:0'],
            'weight_kg' => ['required', 'numeric', 'min:0'],
            'freight_rupees' => ['required', 'numeric', 'min:0'],
            'loading_rupees' => ['nullable', 'numeric', 'min:0'],
            'detention_rupees' => ['nullable', 'numeric', 'min:0'],
            'freight_type' => ['required', Rule::in(Lr::FREIGHT_TYPES)],
            'gst_rate' => ['nullable', Rule::in(\App\Support\InvoiceCalculator::ALLOWED_GST)],
            'paid_now' => ['nullable', 'numeric', 'min:0'],
            'paid_now_method' => ['nullable', Rule::in(['cash', 'upi', 'bank', 'cheque'])],
            'paid_now_on' => ['nullable', 'date'],
            'eway_bill_no' => ['nullable', 'string', 'max:50'],
        ]) + [
            'loading_rupees' => $request->input('loading_rupees', 0),
            'detention_rupees' => $request->input('detention_rupees', 0),
            'paid_now' => $request->input('paid_now', 0),
        ];
    }
}
