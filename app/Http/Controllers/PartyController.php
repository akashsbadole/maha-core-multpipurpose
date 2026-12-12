<?php

namespace App\Http\Controllers;

use App\Models\Invoice;
use App\Models\Party;
use App\Services\LedgerService;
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
        return view('parties.create');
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
        return view('parties.edit', ['party' => $party]);
    }

    public function update(Request $request, Party $party): RedirectResponse
    {
        $party->update($this->validated($request));

        return redirect()->route('parties.show', $party)->with('status', __('messages.saved'));
    }

    /** @return array<string, mixed> */
    private function validated(Request $request): array
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'phone' => ['nullable', 'string', 'max:20'],
            'address' => ['nullable', 'string', 'max:500'],
            'gstin' => ['nullable', 'string', 'size:15'],
            'opening_balance' => ['nullable', 'numeric', 'between:-100000000,100000000'],
            'notes' => ['nullable', 'string', 'max:500'],
        ]);

        if (filled($data['phone'] ?? null) && Phone::normalize($data['phone']) === null) {
            throw ValidationException::withMessages(['phone' => __('messages.phone_invalid')]);
        }

        return [
            'name' => $data['name'],
            'phone' => $data['phone'] ?? null,
            'address' => $data['address'] ?? null,
            'gstin' => isset($data['gstin']) ? strtoupper($data['gstin']) : null,
            'opening_balance_paise' => Money::toPaise($data['opening_balance'] ?? 0),
            'notes' => $data['notes'] ?? null,
        ];
    }
}
