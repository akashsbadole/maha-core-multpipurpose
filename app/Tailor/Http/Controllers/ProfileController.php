<?php

namespace App\Tailor\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Models\Party;
use App\Tailor\Models\Profile;
use App\Tailor\Services\ProfileService;
use App\Tailor\Support\GarmentFields;
use App\Tenancy\TenantContext;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class ProfileController extends Controller
{
    public function index(): View
    {
        return view('tailor.profiles.index', [
            'profiles' => Profile::with('party')->orderBy('garment_type')->paginate(50),
        ]);
    }

    public function create(Request $request): View
    {
        $type = (string) $request->query('garment_type', 'blouse');
        if (! in_array($type, GarmentFields::TYPES, true)) {
            $type = 'blouse';
        }

        return view('tailor.profiles.form', [
            'profile' => null,
            'parties' => Party::orderBy('name')->get(['id', 'name', 'phone']),
            'garmentType' => $type,
            'fields' => GarmentFields::for($type),
            'types' => GarmentFields::TYPES,
        ]);
    }

    public function store(Request $request, ProfileService $service): RedirectResponse
    {
        $data = $request->validate([
            'party_id' => ['required', 'integer', Rule::exists('parties', 'id')->where('tenant_id', app(TenantContext::class)->id())],
            'garment_type' => ['required', Rule::in(GarmentFields::TYPES)],
            'design_notes' => ['nullable', 'string', 'max:5000'],
            'fields' => ['nullable', 'array'],
            'fields.*' => ['nullable', 'string', 'max:50'],
        ]);

        $service->save((int) $data['party_id'], $data['garment_type'], $data['fields'] ?? [], $data['design_notes'] ?? null);

        return redirect()->route('tailor.profiles.index')->with('status', __('messages.saved'));
    }
}
