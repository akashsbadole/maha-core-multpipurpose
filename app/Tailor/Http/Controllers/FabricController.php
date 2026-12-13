<?php

namespace App\Tailor\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Support\Money;
use App\Tailor\Models\Fabric;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class FabricController extends Controller
{
    public function index(): View
    {
        return view('tailor.fabrics.index', ['fabrics' => Fabric::orderBy('name')->paginate(50)]);
    }

    public function store(Request $request): RedirectResponse
    {
        Fabric::create($this->validated($request));

        return back()->with('status', __('messages.saved'));
    }

    public function update(Request $request, Fabric $fabric): RedirectResponse
    {
        $fabric->update($this->validated($request));

        return back()->with('status', __('messages.saved'));
    }

    public function destroy(Fabric $fabric): RedirectResponse
    {
        $fabric->delete();

        return back()->with('status', __('messages.saved'));
    }

    private function validated(Request $request): array
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:150'],
            'qty_meters' => ['nullable', 'numeric', 'min:0'],
            'rate_per_meter' => ['nullable', 'numeric', 'min:0'],
        ]);

        return [
            'name' => trim($data['name']),
            'qty_meters' => $data['qty_meters'] ?? 0,
            'rate_paise_per_meter' => Money::toPaise($data['rate_per_meter'] ?? 0),
        ];
    }
}
