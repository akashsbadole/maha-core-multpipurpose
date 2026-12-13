<?php

namespace App\Dairy\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Models\Party;
use App\Support\Phone;
use App\Dairy\Models\Farmer;
use App\Tenancy\TenantContext;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class FarmerController extends Controller
{
    public function index(): View
    {
        return view('dairy.farmers.index', [
            'farmers' => Farmer::with('party')->orderBy('code')->paginate(50),
        ]);
    }

    public function create(): View
    {
        return view('dairy.farmers.form', [
            'farmer' => null,
            'parties' => Party::orderBy('name')->get(['id', 'name', 'phone']),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'party_id' => ['nullable', 'integer', Rule::exists('parties', 'id')->where('tenant_id', app(TenantContext::class)->id())],
            'name' => ['nullable', 'string', 'max:120'],
            'phone' => ['nullable', 'string', 'max:20'],
            'code' => ['required', 'string', 'max:30'],
            'village' => ['nullable', 'string', 'max:120'],
        ]);

        if (Farmer::where('code', $data['code'])->exists()) {
            throw ValidationException::withMessages(['code' => __('dairy.code_taken')]);
        }

        $partyId = $data['party_id'] ?? null;
        if (! $partyId && filled($data['name'] ?? null)) {
            $phone = Phone::normalize($data['phone'] ?? null);
            $party = ($phone ? Party::where('phone', $phone)->first() : null)
                ?? Party::create(['name' => trim($data['name']), 'phone' => $phone]);
            $partyId = $party->id;
        }
        if (! $partyId) {
            throw ValidationException::withMessages(['party_id' => __('dairy.farmer_required')]);
        }
        if (Farmer::where('party_id', $partyId)->exists()) {
            throw ValidationException::withMessages(['party_id' => __('dairy.farmer_exists')]);
        }

        Farmer::create([
            'party_id' => $partyId, 'code' => trim($data['code']), 'village' => $data['village'] ?? null,
        ]);

        return redirect()->route('dairy.farmers.index')->with('status', __('messages.saved'));
    }

    public function destroy(Farmer $farmer): RedirectResponse
    {
        $farmer->delete();

        return back()->with('status', __('messages.saved'));
    }
}
