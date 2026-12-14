<?php

namespace App\Transport\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Models\Party;
use App\Models\Payment;
use App\Tenancy\TenantContext;
use App\Transport\Models\Lr;
use App\Transport\Models\Trip;
use App\Transport\Models\Vehicle;
use App\Transport\Services\BillingService;
use App\Transport\Support\Aging;
use App\Transport\Support\DocExpiry;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use InvalidArgumentException;

class PageController extends Controller
{
    public function board(): View
    {
        $today = today()->toDateString();
        $vehicles = Vehicle::orderBy('registration')->get();
        $tripsToday = Trip::with(['vehicle', 'driver'])->whereDate('started_on', $today)->get()->keyBy('vehicle_id');

        return view('transport.board', [
            'vehicles' => $vehicles,
            'tripsToday' => $tripsToday,
        ]);
    }

    public function pending(): View
    {
        $lrs = Lr::pending()->with(['consignorParty', 'trip.vehicle'])->orderBy('lr_date')->get();
        $rows = $lrs->map(function (Lr $lr) {
            $days = (int) \Illuminate\Support\Carbon::parse($lr->lr_date)->diffInDays(today());
            return ['lr' => $lr, 'bucket' => Aging::bucket($days), 'days' => $days];
        })->groupBy('bucket');

        return view('transport.pending', ['rows' => $rows]);
    }

    public function alerts(): View
    {
        return view('transport.alerts', [
            'alerts' => DocExpiry::alerts(Vehicle::active()->get(), today()),
        ]);
    }

    public function billForm(Request $request): View
    {
        $partyId = (int) $request->query('party_id', 0);
        $lrs = $partyId > 0
            ? Lr::where('consignor_party_id', $partyId)->where('freight_type', Lr::FREIGHT_TO_BE_BILLED)
                ->whereNull('invoice_id')->orderBy('lr_date')->get()
            : collect();

        return view('transport.bill', [
            'parties' => Party::orderBy('name')->get(['id', 'name', 'phone']),
            'partyId' => $partyId,
            'lrs' => $lrs,
        ]);
    }

    public function bill(Request $request, BillingService $billing): RedirectResponse
    {
        $data = $request->validate([
            'party_id' => ['required', 'integer', Rule::exists('parties', 'id')->where('tenant_id', app(TenantContext::class)->id())],
            'lr_ids' => ['required', 'array', 'min:1'],
            'lr_ids.*' => ['integer'],
            'issue_date' => ['required', 'date'],
            'collect_rupees' => ['nullable', 'numeric', 'min:0'],
            'method' => ['nullable', Rule::in(Payment::METHODS)],
        ]);

        try {
            $invoice = $billing->billLrs((int) $data['party_id'], $data['lr_ids'], $data['issue_date'], $data['collect_rupees'] ?? null, $data['method'] ?? null);
        } catch (InvalidArgumentException $e) {
            return back()->withInput()->with('error', $e->getMessage());
        }

        return redirect()->route('invoices.show', $invoice)->with('status', __('transport.bill_done'));
    }
}
