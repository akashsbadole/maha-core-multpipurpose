<?php

namespace App\Broker\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Support\Money;
use App\Broker\Models\Property;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class PropertyController extends Controller
{
    public function index(): View
    {
        return view('broker.properties.index', ['properties' => Property::orderBy('title')->paginate(50)]);
    }

    public function create(): View
    {
        return view('broker.properties.form', ['property' => null]);
    }

    public function store(Request $request): RedirectResponse
    {
        Property::create($this->validated($request));

        return redirect()->route('broker.properties.index')->with('status', __('messages.saved'));
    }

    public function edit(Property $property): View
    {
        return view('broker.properties.form', ['property' => $property]);
    }

    public function update(Request $request, Property $property): RedirectResponse
    {
        $property->update($this->validated($request));

        return redirect()->route('broker.properties.index')->with('status', __('messages.saved'));
    }

    public function destroy(Property $property): RedirectResponse
    {
        if ($property->deals()->exists()) {
            return back()->with('error', __('broker.property_delete_blocked'));
        }
        $property->delete();

        return redirect()->route('broker.properties.index')->with('status', __('messages.saved'));
    }

    private function validated(Request $request): array
    {
        $data = $request->validate([
            'owner_name' => ['required', 'string', 'max:120'],
            'owner_phone' => ['nullable', 'string', 'max:20'],
            'title' => ['required', 'string', 'max:200'],
            'locality' => ['nullable', 'string', 'max:120'],
            'bhk' => ['nullable', 'string', 'max:20'],
            'size_sqft' => ['nullable', 'numeric', 'min:0'],
            'price' => ['required', 'numeric', 'min:0'],
            'kind' => ['required', Rule::in(Property::KINDS)],
            'photo_url' => ['nullable', 'string', 'max:500'],
            'status' => ['required', Rule::in(Property::STATUSES)],
        ]);

        return [
            'owner_name' => trim($data['owner_name']),
            'owner_phone' => $data['owner_phone'] ?? null,
            'title' => trim($data['title']),
            'locality' => $data['locality'] ?? null,
            'bhk' => $data['bhk'] ?? null,
            'size_sqft' => $data['size_sqft'] ?? null,
            'price_paise' => Money::toPaise($data['price']),
            'kind' => $data['kind'],
            'photo_url' => $data['photo_url'] ?? null,
            'status' => $data['status'],
        ];
    }
}
