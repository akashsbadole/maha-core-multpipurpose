<?php

namespace App\Http\Controllers;

use App\Models\Invoice;
use App\Models\Party;
use App\Models\Reminder;
use App\Services\LedgerService;
use App\Services\WalkInCustomer;
use App\Support\Gstin;
use App\Support\IndianStates;
use App\Support\Money;
use App\Support\Phone;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class PartyController extends Controller
{
    public function index(Request $request): View
    {
        $q = trim((string) $request->query('q', ''));

        $parties = Party::withBalance()
            ->when($q !== '', function ($query) use ($q) {
                $like = '%' . addcslashes($q, '%_\\') . '%';
                $query->where(fn ($w) => $w->where('parties.name', 'like', $like)->orWhere('parties.phone', 'like', $like));
            })
            ->orderBy('parties.name')
            ->paginate(20)
            ->withQueryString();

        return view('parties.index', ['parties' => $parties, 'q' => $q]);
    }

    public function create(): View
    {
        return view('parties.create', ['states' => IndianStates::all()]);
    }

    public function store(Request $request): RedirectResponse
    {
        $party = Party::create($this->validated($request));

        return redirect()->route('parties.show', $party)->with('status', __('messages.saved'));
    }

    public function show(Party $party, LedgerService $ledger): View
    {
        $withBalance = Party::withBalance()->whereKey($party->id)->firstOrFail();

        return view('parties.show', [
            'party' => $party,
            'balance' => (int) $withBalance->balance_paise,
            'advance' => $ledger->advance($party),
            'statement' => $ledger->statement($party),
            'openInvoices' => Invoice::where('party_id', $party->id)->open()->count(),
        ]);
    }

    public function edit(Party $party): View
    {
        return view('parties.edit', ['party' => $party, 'states' => IndianStates::all()]);
    }

    public function update(Request $request, Party $party): RedirectResponse
    {
        $party->update($this->validated($request, $party));

        return redirect()->route('parties.show', $party)->with('status', __('messages.saved'));
    }

    public function destroy(Party $party): RedirectResponse
    {
        $isWalkIn = $party->name === WalkInCustomer::NAME;

        if ($isWalkIn
            || $party->invoices()->exists()
            || $party->payments()->exists()
            || Reminder::where('party_id', $party->id)->exists()) {
            return redirect()->route('parties.show', $party)->with('error', __('messages.party_delete_blocked'));
        }

        $party->delete();

        return redirect()->route('parties.index')->with('status', __('messages.party_deleted'));
    }

    /** @return array<string, mixed> */
    private function validated(Request $request, ?Party $party = null): array
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'phone' => ['nullable', 'string', 'max:20'],
            'address' => ['nullable', 'string', 'max:500'],
            'gstin' => ['nullable', 'string', 'size:15'],
            'state_code' => ['nullable', 'string', 'size:2', \Illuminate\Validation\Rule::in(array_keys(IndianStates::all()))],
            'opening_balance' => ['nullable', 'numeric', 'between:-100000000,100000000'],
            'notes' => ['nullable', 'string', 'max:500'],
        ]);

        if (filled($data['phone'] ?? null) && Phone::normalize($data['phone']) === null) {
            throw ValidationException::withMessages(['phone' => __('messages.phone_invalid')]);
        }

        $gstin = Gstin::normalize($data['gstin'] ?? null);
        if ($gstin !== null && ! Gstin::isValid($gstin)) {
            throw ValidationException::withMessages(['gstin' => __('settings.gstin_invalid')]);
        }
        if ($gstin !== null && ! IndianStates::contains(Gstin::stateCode($gstin))) {
            throw ValidationException::withMessages(['gstin' => __('settings.gstin_invalid')]);
        }
        if ($gstin !== null && isset($data['state_code']) && $data['state_code'] !== Gstin::stateCode($gstin)) {
            throw ValidationException::withMessages(['state_code' => __('messages.state_gstin_mismatch')]);
        }

        $openingBalancePaise = Money::toPaise($data['opening_balance'] ?? 0);

        if ($party !== null
            && array_key_exists('opening_balance', $data)
            && ($party->invoices()->exists() || $party->payments()->exists())
            && $openingBalancePaise !== (int) $party->opening_balance_paise) {
            throw ValidationException::withMessages(['opening_balance' => __('messages.opening_balance_locked')]);
        }

        return [
            'name' => $data['name'],
            'phone' => $data['phone'] ?? null,
            'address' => $data['address'] ?? null,
            'gstin' => $gstin,
            'state_code' => $gstin !== null ? Gstin::stateCode($gstin) : ($data['state_code'] ?? null),
            'opening_balance_paise' => $openingBalancePaise,
            'notes' => $data['notes'] ?? null,
        ];
    }
}
