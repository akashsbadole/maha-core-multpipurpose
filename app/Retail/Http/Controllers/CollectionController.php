<?php

namespace App\Retail\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Models\Invoice;
use App\Models\Party;
use App\Retail\Models\Promise;
use App\Retail\Support\Aging;
use App\Services\WalkInCustomer;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class CollectionController extends Controller
{
    public function index(): View
    {
        $parties = Party::withBalance()
            ->where('parties.name', '<>', WalkInCustomer::NAME)
            ->orderByDesc('balance_paise')
            ->limit(300)
            ->get()
            ->filter(fn ($p) => (int) $p->balance_paise > 0)
            ->values();

        $ids = $parties->pluck('id')->all();

        $open = Invoice::open()->whereIn('party_id', $ids)->get(['party_id', 'issue_date', 'total_paise', 'paid_paise'])
            ->map(fn (Invoice $i) => [
                'party_id' => $i->party_id,
                'issue_date' => $i->issue_date->toDateString(),
                'due_paise' => $i->duePaise(),
            ])->all();

        $aging = Aging::summarize($open, today()->toDateString(), $parties->pluck('opening_balance_paise', 'id')->all());

        $promises = Promise::whereIn('party_id', $ids)->orderByDesc('id')->get()->unique('party_id')->keyBy('party_id');

        return view('retail.collections.index', [
            'parties' => $parties,
            'aging' => $aging,
            'promises' => $promises,
            'totalDue' => (int) $parties->sum('balance_paise'),
            'buckets' => Aging::BUCKETS,
        ]);
    }

    public function promise(Request $request, Party $party): RedirectResponse
    {
        $data = $request->validate([
            'promised_on' => ['required', 'date', 'after_or_equal:today'],
            'note' => ['nullable', 'string', 'max:200'],
        ]);

        Promise::create(['party_id' => $party->id, 'promised_on' => $data['promised_on'], 'note' => $data['note'] ?? null]);

        return back()->with('status', __('messages.saved'));
    }
}
