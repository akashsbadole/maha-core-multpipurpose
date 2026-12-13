<?php

namespace App\Agri\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Models\Party;
use App\Agri\Models\FarmerProfile;
use App\Tenancy\TenantContext;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class FarmerController extends Controller
{
    public function index(): View
    {
        return view('agri.farmers.index', [
            'profiles' => FarmerProfile::with('party')->orderBy('village')->orderBy('id')->paginate(50),
        ]);
    }

    public function create(): View
    {
        return view('agri.farmers.form', [
            'profile' => null,
            'parties' => Party::orderBy('name')->get(['id', 'name', 'phone']),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $this->validated($request);
        FarmerProfile::updateOrCreate(['party_id' => $data['party_id']], $data);

        return redirect()->route('agri.farmers.index')->with('status', __('messages.saved'));
    }

    public function edit(FarmerProfile $profile): View
    {
        return view('agri.farmers.form', [
            'profile' => $profile,
            'parties' => Party::orderBy('name')->get(['id', 'name', 'phone']),
        ]);
    }

    public function update(Request $request, FarmerProfile $profile): RedirectResponse
    {
        $profile->update($this->validated($request));

        return redirect()->route('agri.farmers.index')->with('status', __('messages.saved'));
    }

    public function destroy(FarmerProfile $profile): RedirectResponse
    {
        $profile->delete();

        return redirect()->route('agri.farmers.index')->with('status', __('messages.saved'));
    }

    private function validated(Request $request): array
    {
        $data = $request->validate([
            'party_id' => ['required', 'integer', Rule::exists('parties', 'id')->where('tenant_id', app(TenantContext::class)->id())],
            'village' => ['required', 'string', 'max:120'],
            'taluka' => ['nullable', 'string', 'max:120'],
            'acres' => ['nullable', 'numeric', 'min:0'],
            'crops' => ['nullable', 'string', 'max:500'],
            'guarantor_name' => ['nullable', 'string', 'max:120'],
            'guarantor_phone' => ['nullable', 'string', 'max:20'],
        ]);

        return [
            'party_id' => $data['party_id'],
            'village' => trim($data['village']),
            'taluka' => $data['taluka'] ?? null,
            'acres' => $data['acres'] ?? null,
            'crops' => $data['crops'] ?? null,
            'guarantor_name' => $data['guarantor_name'] ?? null,
            'guarantor_phone' => $data['guarantor_phone'] ?? null,
        ];
    }
}
