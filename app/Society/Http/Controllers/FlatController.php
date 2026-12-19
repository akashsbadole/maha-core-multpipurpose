<?php

namespace App\Society\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Models\Party;
use App\Society\Models\Flat;
use App\Society\Services\FlatImportService;
use App\Society\Support\FlatCsv;
use Illuminate\Database\QueryException;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class FlatController extends Controller
{
    public function index(): View
    {
        $flats = Flat::ordered()->with('party')->paginate(50);

        $balances = Party::withBalance()
            ->whereIn('parties.id', $flats->pluck('party_id')->filter()->unique()->all())
            ->get()->keyBy('id');

        return view('society.flats.index', ['flats' => $flats, 'balances' => $balances]);
    }

    public function create(): View
    {
        return view('society.flats.form', ['flat' => null, 'parties' => $this->parties()]);
    }

    public function store(Request $request): RedirectResponse
    {
        try {
            Flat::create($this->validated($request));
        } catch (UniqueConstraintViolationException) {
            throw ValidationException::withMessages([
                'wing' => __('society.flat_exists'),
                'number' => __('society.flat_exists'),
            ]);
        }

        return redirect()->route('society.flats.index')->with('status', __('messages.saved'));
    }

    public function show(Flat $flat): View
    {
        $flat->load('party');

        $balance = $flat->party ? (int) Party::withBalance()->whereKey($flat->party->id)->value('balance_paise') : 0;

        return view('society.flats.show', [
            'flat' => $flat,
            'balance' => $balance,
            'complaints' => $flat->complaints()->latest('id')->get(),
            'bills' => $flat->maintenanceBills()->with('invoice')->orderByDesc('period')->orderByDesc('id')->get(),
            'months' => __('society.months'),
        ]);
    }

    public function edit(Flat $flat): View
    {
        return view('society.flats.form', ['flat' => $flat, 'parties' => $this->parties()]);
    }

    public function update(Request $request, Flat $flat): RedirectResponse
    {
        try {
            $flat->update($this->validated($request, $flat));
        } catch (UniqueConstraintViolationException) {
            throw ValidationException::withMessages([
                'wing' => __('society.flat_exists'),
                'number' => __('society.flat_exists'),
            ]);
        }

        return redirect()->route('society.flats.index')->with('status', __('messages.saved'));
    }

    public function destroy(Flat $flat): RedirectResponse
    {
        if ($flat->maintenanceBills()->exists() || $flat->complaints()->exists()) {
            return back()->with('error', __('society.flat_delete_blocked'));
        }

        try {
            $flat->delete();
        } catch (QueryException) {
            return back()->with('error', __('society.flat_delete_blocked'));
        }

        return redirect()->route('society.flats.index')->with('status', __('messages.saved'));
    }

    public function importForm(): View
    {
        return view('society.flats.import');
    }

    public function import(Request $request, FlatImportService $service): RedirectResponse
    {
        $data = $request->validate(['rows' => ['required', 'string', 'max:200000']]);

        $parsed = FlatCsv::parse($data['rows']);

        if ($parsed['errors'] !== []) {
            return back()->withInput()->with('import_errors', $parsed['errors']);
        }

        if ($parsed['rows'] === []) {
            throw ValidationException::withMessages(['rows' => __('society.import_empty')]);
        }

        $result = $service->import($parsed['rows']);

        return redirect()->route('society.flats.index')->with('status', __('society.import_done', $result));
    }

    /** @return \Illuminate\Database\Eloquent\Collection<int, Party> */
    private function parties()
    {
        return Party::orderBy('name')->get(['id', 'name', 'phone']);
    }

    /** @return array<string,mixed> */
    private function validated(Request $request, ?Flat $current = null): array
    {
        $data = $request->validate([
            'wing' => ['nullable', 'string', 'max:10', 'regex:/^[A-Za-z0-9]*$/'],
            'number' => ['required', 'string', 'max:10', 'regex:/^[A-Za-z0-9]+$/'],
            'area_sqft' => ['nullable', 'numeric', 'min:0', 'max:99999.99'],
            'party_id' => ['nullable', 'integer', Rule::exists('parties', 'id')->where('tenant_id', app(\App\Tenancy\TenantContext::class)->id())],
            'occupancy' => ['required', Rule::in(Flat::OCCUPANCY)],
        ]);

        $wing = strtoupper(trim($data['wing'] ?? ''));
        $number = strtoupper(trim($data['number']));

        $exists = Flat::where('wing', $wing)->where('number', $number)
            ->when($current, fn ($q) => $q->where('id', '<>', $current->id))
            ->exists();

        if ($exists) {
            throw ValidationException::withMessages(['number' => __('society.flat_exists')]);
        }

        return [
            'wing' => $wing,
            'number' => $number,
            'area_sqft' => $data['area_sqft'] ?? null,
            'party_id' => $data['party_id'] ?? null,
            'occupancy' => $data['occupancy'],
        ];
    }
}
