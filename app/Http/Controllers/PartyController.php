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
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class PartyController extends Controller
{
    public function index(Request $request): View|StreamedResponse
    {
        $q = trim((string) $request->query('q', ''));

        $query = Party::withBalance()
            ->when($q !== '', function ($query) use ($q) {
                $like = '%' . addcslashes($q, '%_\\') . '%';
                $query->where(fn ($w) => $w->where('parties.name', 'like', $like)->orWhere('parties.phone', 'like', $like));
            })
            ->orderBy('parties.name');

        if ($request->query('export') === 'csv') {
            return response()->streamDownload(function () use ($query) {
                $out = fopen('php://output', 'w');
                fputcsv($out, ['Name', 'Phone', 'Address', 'GSTIN', 'State Code', 'Opening Balance (INR)', 'Notes']);
                foreach ($query->cursor() as $p) {
                    fputcsv($out, [
                        $p->name,
                        $p->phone ? '+'.$p->phone : '',
                        $p->address,
                        $p->gstin,
                        $p->state_code,
                        Money::fromPaise((int) $p->opening_balance_paise),
                        $p->notes,
                    ]);
                }
                fclose($out);
            }, 'customers.csv', ['Content-Type' => 'text/csv; charset=UTF-8']);
        }

        $parties = $query->paginate(20)->withQueryString();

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

    public function importCsv(Request $request): RedirectResponse
    {
        $request->validate([
            'csv' => ['required', 'file', 'mimes:csv,txt', 'max:2048'],
        ]);

        $file = $request->file('csv');
        $handle = fopen($file->getRealPath(), 'r');
        if (! $handle) {
            return back()->with('error', 'Could not read CSV file.');
        }

        $header = fgetcsv($handle);
        if (! $header) {
            fclose($handle);
            return back()->with('error', 'CSV file is empty.');
        }
        $map = [];
        foreach ($header as $i => $col) {
            $key = strtolower(trim((string) $col));
            $key = preg_replace('/[^a-z0-9]+/', '_', $key);
            $map[$key] = $i;
        }

        $get = function (array $row, array $keys) use ($map): string {
            foreach ($keys as $k) {
                if (isset($map[$k]) && isset($row[$map[$k]])) {
                    return trim((string) $row[$map[$k]]);
                }
            }
            return '';
        };

        $created = 0; $skipped = 0;
        DB::beginTransaction();
        try {
            while (($row = fgetcsv($handle)) !== false) {
                if (count(array_filter($row, fn ($v) => trim((string) $v) !== '')) === 0) continue;
                $name = $get($row, ['name', 'party_name', 'customer_name']);
                if ($name === '') { $skipped++; continue; }
                $phoneRaw = $get($row, ['phone', 'mobile', 'phone_number']);
                $phone = $phoneRaw !== '' ? Phone::normalize($phoneRaw) : null;
                if ($phoneRaw !== '' && $phone === null) { $skipped++; continue; }

                if ($phone) {
                    $exists = Party::where('phone', $phone)->exists();
                    if ($exists) { $skipped++; continue; }
                } else {
                    $exists = Party::whereRaw('LOWER(name) = ?', [strtolower($name)])->exists();
                    if ($exists) { $skipped++; continue; }
                }

                $gstin = Gstin::normalize($get($row, ['gstin', 'tax_id', 'gst']));
                if ($gstin !== null && ! Gstin::isValid($gstin)) { $gstin = null; }
                $state = $get($row, ['state_code', 'state']);
                $state = $state !== '' ? substr(preg_replace('/\D/', '', $state), 0, 2) : null;
                if ($gstin) { $state = Gstin::stateCode($gstin); }
                $opening = (float) str_replace([',', '₹', ' '], '', $get($row, ['opening_balance_inr', 'opening_balance', 'balance']));

                Party::create([
                    'name' => $name,
                    'phone' => $phone,
                    'address' => $get($row, ['address']) ?: null,
                    'gstin' => $gstin,
                    'state_code' => $state ?: null,
                    'opening_balance_paise' => Money::toPaise($opening),
                    'notes' => $get($row, ['notes', 'note']) ?: null,
                ]);
                $created++;
            }
            DB::commit();
        } catch (\Throwable $e) {
            DB::rollBack();
            fclose($handle);
            return back()->with('error', 'Import failed: '.$e->getMessage());
        }
        fclose($handle);

        return back()->with('status', "Imported {$created} customers. Skipped {$skipped}.");
    }
}
