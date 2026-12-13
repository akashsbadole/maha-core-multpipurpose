<?php

namespace App\Dairy\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Models\Party;
use App\Dairy\Models\Commodity;
use App\Dairy\Models\Farmer;
use App\Dairy\Models\Slip;
use App\Dairy\Services\ProduceService;
use App\Tenancy\TenantContext;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use InvalidArgumentException;

class ProduceController extends Controller
{
    public function __construct(private readonly ProduceService $produce)
    {
    }

    public function index(): View
    {
        $tid = app(TenantContext::class)->id();

        return view('dairy.produce.index', [
            'commodities' => Commodity::orderBy('name')->get(),
            'slips' => Slip::with(['farmer', 'buyer', 'commodity', 'invoice'])->orderByDesc('on_date')->orderByDesc('id')->paginate(50),
            'parties' => Party::orderBy('name')->get(['id', 'name', 'phone']),
            'farmers' => Farmer::with('party')->orderBy('code')->get(),
            'rates' => \App\Dairy\Models\DailyRate::with('commodity')->orderByDesc('on_date')->limit(30)->get(),
        ]);
    }

    public function commodity(Request $request): RedirectResponse
    {
        $data = $request->validate(['name' => ['required', 'string', 'max:120']]);
        Commodity::firstOrCreate(['name' => trim($data['name'])]);

        return back()->with('status', __('messages.saved'));
    }

    public function rate(Request $request): RedirectResponse
    {
        $tid = app(TenantContext::class)->id();
        $data = $request->validate([
            'on_date' => ['required', 'date'],
            'commodity_id' => ['required', 'integer', Rule::exists('dairy_commodities', 'id')->where('tenant_id', $tid)],
            'rate' => ['required', 'numeric', 'min:0'],
            'hamali' => ['nullable', 'numeric', 'min:0'],
            'commission_pct' => ['nullable', 'numeric', 'min:0', 'max:100'],
        ]);

        $this->produce->recordRate($data['on_date'], Commodity::findOrFail($data['commodity_id']), $data['rate'], $data['hamali'] ?? 0, $data['commission_pct'] ?? 0);

        return back()->with('status', __('messages.saved'));
    }

    public function slip(Request $request): RedirectResponse
    {
        $tid = app(TenantContext::class)->id();
        $data = $request->validate([
            'farmer_party_id' => ['required', 'integer', Rule::exists('parties', 'id')->where('tenant_id', $tid)],
            'buyer_party_id' => ['nullable', 'integer', Rule::exists('parties', 'id')->where('tenant_id', $tid)],
            'commodity_id' => ['required', 'integer', Rule::exists('dairy_commodities', 'id')->where('tenant_id', $tid)],
            'on_date' => ['required', 'date'],
            'gross_kg' => ['required', 'numeric', 'min:0'],
            'tare_kg' => ['nullable', 'numeric', 'min:0'],
        ]);

        try {
            $this->produce->recordSlip(
                Party::findOrFail($data['farmer_party_id']),
                ! empty($data['buyer_party_id']) ? Party::findOrFail($data['buyer_party_id']) : null,
                Commodity::findOrFail($data['commodity_id']),
                $data['on_date'], $data['gross_kg'], $data['tare_kg'] ?? 0,
            );
        } catch (InvalidArgumentException $e) {
            return back()->withInput()->with('error', $e->getMessage());
        }

        return back()->with('status', __('messages.saved'));
    }

    public function invoiceBuyer(Request $request): RedirectResponse
    {
        $tid = app(TenantContext::class)->id();
        $data = $request->validate([
            'buyer_party_id' => ['required', 'integer', Rule::exists('parties', 'id')->where('tenant_id', $tid)],
            'slip_ids' => ['required', 'array', 'min:1'],
            'slip_ids.*' => ['integer'],
            'issue_date' => ['required', 'date'],
        ]);

        try {
            $invoice = $this->produce->invoiceBuyer($data['slip_ids'], Party::findOrFail($data['buyer_party_id']), $data['issue_date']);
        } catch (InvalidArgumentException $e) {
            return back()->withInput()->with('error', $e->getMessage());
        }

        return redirect()->route('invoices.show', $invoice)->with('status', __('messages.saved'));
    }

    public function history(Commodity $commodity): View
    {
        return view('dairy.produce.history', [
            'commodity' => $commodity,
            'rates' => $commodity->rates()->limit(90)->get(),
            'slips' => $commodity->slips()->with(['farmer', 'buyer'])->orderByDesc('on_date')->limit(50)->get(),
        ]);
    }
}
