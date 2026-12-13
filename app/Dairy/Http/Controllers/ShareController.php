<?php

namespace App\Dairy\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Models\Party;
use App\Dairy\Models\Farmer;
use App\Dairy\Models\ShareEntry;
use App\Dairy\Services\ShareService;
use App\Tenancy\TenantContext;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ShareController extends Controller
{
    public function __construct(private readonly ShareService $shares)
    {
    }

    public function index(): View
    {
        $entries = ShareEntry::with('farmer')->orderByDesc('on_date')->orderByDesc('id')->paginate(50);
        $balances = [];
        foreach (Farmer::with('party')->get() as $farmer) {
            $balances[$farmer->party_id] = $this->shares->balanceFor($farmer->party);
        }

        return view('dairy.shares.index', [
            'entries' => $entries,
            'balances' => $balances,
            'farmers' => Farmer::with('party')->orderBy('code')->get(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'farmer_party_id' => ['required', 'integer', Rule::exists('parties', 'id')->where('tenant_id', app(TenantContext::class)->id())],
            'kind' => ['required', Rule::in(ShareEntry::KINDS)],
            'amount' => ['required', 'numeric', 'min:0.01'],
            'on_date' => ['required', 'date'],
            'note' => ['nullable', 'string', 'max:255'],
        ]);

        $farmer = Farmer::with('party')->where('party_id', $data['farmer_party_id'])->firstOrFail();
        $this->shares->record($farmer->party, $data['kind'], $data['amount'], $data['on_date'], $data['note'] ?? null);

        return back()->with('status', __('messages.saved'));
    }

    /** CSV of farmer payments in a date range, for uploading to the bank. */
    public function bankExport(Request $request): StreamedResponse
    {
        $from = (string) $request->query('from', today()->startOfMonth()->toDateString());
        $to = (string) $request->query('to', today()->toDateString());

        $payments = \App\Models\PayablePayment::where('payee_type', Party::class)
            ->where('kind', 'payable')
            ->whereBetween('paid_on', [$from, $to])
            ->orderBy('paid_on')->orderBy('id')->get();

        $parties = Party::whereIn('id', $payments->pluck('payee_id')->unique())->get()->keyBy('id');

        return response()->streamDownload(function () use ($payments, $parties) {
            $out = fopen('php://output', 'w');
            fputcsv($out, ['Date', 'Farmer', 'Phone', 'Amount', 'Method', 'Reference']);
            foreach ($payments as $p) {
                $farmer = $parties[$p->payee_id] ?? null;
                fputcsv($out, [
                    $p->paid_on->toDateString(),
                    $farmer?->name ?? '',
                    $farmer?->phone ?? '',
                    number_format($p->amount_paise / 100, 2, '.', ''),
                    $p->method,
                    $p->reference ?? '',
                ]);
            }
            fclose($out);
        }, 'farmer-payments.csv', ['Content-Type' => 'text/csv']);
    }
}
