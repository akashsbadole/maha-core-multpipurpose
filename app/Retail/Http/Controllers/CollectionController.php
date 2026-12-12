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

        $allPromises = Promise::whereIn('party_id', $ids)->orderByDesc('id')->get();

        // Latest promise per party, with the latest *pending* promise taking
        // precedence: a pending promise is the outstanding one to follow up,
        // while a fulfilled/cancelled latest promise is shown only as a note
        // when no pending promise exists for that party. Null status (rows
        // predating the status column) counts as pending.
        $latestByParty = $allPromises->unique('party_id')->keyBy('party_id');
        $latestPendingByParty = $allPromises
            ->filter(fn (Promise $promise) => $promise->isPending())
            ->unique('party_id')->keyBy('party_id');

        // put() (not merge()) so the integer party_id keys are preserved and
        // a pending promise overwrites the latest-overall one for its party.
        $promises = $latestByParty;
        foreach ($latestPendingByParty as $partyId => $pendingPromise) {
            $promises->put($partyId, $pendingPromise);
        }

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

        Promise::create([
            'party_id' => $party->id,
            'promised_on' => $data['promised_on'],
            'note' => $data['note'] ?? null,
            'status' => Promise::STATUS_PENDING,
            'fulfilled_at' => null,
        ]);

        return back()->with('status', __('messages.saved'));
    }

    public function fulfil(Promise $promise): RedirectResponse
    {
        $promise->update([
            'status' => Promise::STATUS_FULFILLED,
            'fulfilled_at' => now(),
        ]);

        return back()->with('status', __('messages.saved'));
    }

    public function cancel(Promise $promise): RedirectResponse
    {
        $promise->update([
            'status' => Promise::STATUS_CANCELLED,
            'fulfilled_at' => null,
        ]);

        return back()->with('status', __('messages.saved'));
    }

    public function destroy(Promise $promise): RedirectResponse
    {
        // Hard delete: accepted audit trade-off for a mistaken promise entry.
        $promise->delete();

        return back()->with('status', __('messages.saved'));
    }
}
