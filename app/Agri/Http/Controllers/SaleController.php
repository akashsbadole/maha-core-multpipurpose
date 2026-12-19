<?php

namespace App\Agri\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Models\Invoice;
use App\Models\Party;
use App\Models\Payment;
use App\Agri\Models\CreditSale;
use App\Agri\Models\Product;
use App\Agri\Models\Season;
use App\Agri\Services\CreditSaleService;
use App\Tenancy\TenantContext;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use InvalidArgumentException;

class SaleController extends Controller
{
    public function __construct(private readonly CreditSaleService $sales)
    {
    }

    public function index(Request $request): View
    {
        $seasonId = (int) $request->query('season_id', 0);

        return view('agri.sales.index', [
            'sales' => CreditSale::with(['invoice.party', 'season'])
                ->when($seasonId > 0, fn ($q) => $q->where('season_id', $seasonId))
                ->orderByDesc('id')->paginate(50),
            'seasons' => Season::orderByDesc('id')->get(),
            'seasonId' => $seasonId,
            'dueThisWeek' => CreditSale::open()
                ->whereBetween('expected_recovery_on', [today()->toDateString(), today()->addDays(7)->toDateString()])
                ->with(['invoice.party'])->get(),
            'promisedToday' => CreditSale::open()
                ->whereDate('promised_on', today())->with(['invoice.party'])->get(),
        ]);
    }

    public function create(): View
    {
        return view('agri.sales.form', [
            'parties' => Party::orderBy('name')->get(['id', 'name', 'phone']),
            'products' => Product::active()->orderBy('name')->get(),
            'seasons' => Season::orderByDesc('id')->get(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'party_id' => ['required', 'integer', Rule::exists('parties', 'id')->where('tenant_id', app(TenantContext::class)->id())],
            'season_id' => ['nullable', 'integer', Rule::exists('agri_seasons', 'id')->where('tenant_id', app(TenantContext::class)->id())],
            'expected_recovery_on' => ['nullable', 'date'],
            'discount_pct' => ['nullable', 'numeric', 'min:0', 'max:100'],
            'discount_until_on' => ['nullable', 'date'],
            'product_ids' => ['required', 'array', 'min:1'],
            'product_ids.*' => ['integer'],
            'qtys' => ['required', 'array'],
            'qtys.*' => ['nullable', 'numeric', 'min:0'],
        ]);

        $lines = [];
        foreach ($data['product_ids'] as $i => $pid) {
            $qty = $data['qtys'][$i] ?? null;
            if ($qty !== null && $qty !== '' && (float) $qty > 0) {
                $lines[] = ['product_id' => (int) $pid, 'qty' => $qty];
            }
        }
        if ($lines === []) {
            return back()->withInput()->with('error', __('agri.lines_required'));
        }

        try {
            $sale = $this->sales->sell(
                Party::findOrFail($data['party_id']),
                ! empty($data['season_id']) ? Season::findOrFail($data['season_id']) : null,
                $lines, $data['expected_recovery_on'] ?? null,
                $data['discount_pct'] ?? 0, $data['discount_until_on'] ?? null,
            );
        } catch (InvalidArgumentException $e) {
            return back()->withInput()->with('error', $e->getMessage());
        }

        return redirect()->route('agri.sales.show', $sale->invoice_id)->with('status', __('messages.saved'));
    }

    public function show(int $invoice): View
    {
        $invoice = Invoice::with(['party', 'items'])->findOrFail($invoice);
        $sale = CreditSale::where('invoice_id', $invoice->id)->with('season')->first();

        $balance = $invoice->party ? (int) Party::withBalance()->whereKey($invoice->party->id)->value('balance_paise') : 0;

        return view('agri.sales.show', [
            'invoice' => $invoice,
            'sale' => $sale,
            'balance' => $balance,
            'village' => $invoice->party
                ? \App\Agri\Models\FarmerProfile::where('party_id', $invoice->party->id)->value('village')
                : null,
        ]);
    }

    public function collect(Request $request, Invoice $invoice): RedirectResponse
    {
        $data = $request->validate([
            'amount' => ['required', 'numeric', 'min:0.01'],
            'method' => ['required', Rule::in(Payment::METHODS)],
            'paid_on' => ['required', 'date'],
        ]);

        try {
            $this->sales->collect($invoice, $data['amount'], $data['method'], $data['paid_on']);
        } catch (\InvalidArgumentException $e) {
            return back()->with('error', $e->getMessage());
        }

        return back()->with('status', __('messages.saved'));
    }

    public function promise(Request $request, Invoice $invoice): RedirectResponse
    {
        $data = $request->validate(['promised_on' => ['required', 'date']]);
        $this->sales->promise($invoice, $data['promised_on']);

        return back()->with('status', __('messages.saved'));
    }

    public function writeOff(Request $request, Invoice $invoice): RedirectResponse
    {
        $data = $request->validate([
            'amount' => ['required', 'numeric', 'min:0.01'],
            'notes' => ['nullable', 'string', 'max:255'],
        ]);

        try {
            $this->sales->writeOff($invoice, $data['amount'], $data['notes'] ?? null);
        } catch (\InvalidArgumentException $e) {
            return back()->with('error', $e->getMessage());
        }

        return back()->with('status', __('messages.saved'));
    }

    public function village(): View
    {
        return view('agri.village', ['villages' => $this->sales->villageOutstanding()]);
    }

    public function summary(Season $season): View
    {
        return view('agri.summary', [
            'season' => $season,
            'summary' => $this->sales->seasonSummary($season),
            'ageing' => $this->sales->seasonAgeing($season),
        ]);
    }
}
