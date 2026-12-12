<?php

namespace App\Retail\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Retail\Models\Item;
use App\Support\InvoiceCalculator;
use App\Support\Money;
use App\Tenancy\TenantContext;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class ItemController extends Controller
{
    public function index(Request $request): View
    {
        $q = trim((string) $request->query('q', ''));

        $items = Item::query()
            ->when($q !== '', fn ($query) => $query->where('name', 'like', '%' . addcslashes($q, '%_\\') . '%'))
            ->orderBy('name')->paginate(40)->withQueryString();

        return view('retail.items.index', ['items' => $items, 'q' => $q]);
    }

    public function create(): View
    {
        return view('retail.items.form', ['item' => null]);
    }

    public function store(Request $request): RedirectResponse
    {
        Item::create($this->validated($request));

        return redirect()->route('retail.items.index')->with('status', __('messages.saved'));
    }

    public function edit(Item $item): View
    {
        return view('retail.items.form', ['item' => $item]);
    }

    public function update(Request $request, Item $item): RedirectResponse
    {
        $item->update($this->validated($request, $item));

        return redirect()->route('retail.items.index')->with('status', __('messages.saved'));
    }

    public function destroy(Item $item): RedirectResponse
    {
        // Bills snapshot item name/rate/GST onto invoice lines, so no
        // incoming FK references retail_items and a hard delete is safe.
        $item->delete();

        return redirect()->route('retail.items.index')->with('status', __('messages.saved'));
    }

    /** @return array<string,mixed> */
    private function validated(Request $request, ?Item $current = null): array
    {
        $tenantId = app(TenantContext::class)->id();

        $data = $request->validate([
            'name' => ['required', 'string', 'max:150', Rule::unique('retail_items', 'name')->where('tenant_id', $tenantId)->ignore($current?->id)],
            'unit' => ['required', Rule::in(Item::UNITS)],
            'rate' => ['required', 'numeric', 'min:0', 'max:100000000'],
            'gst_rate' => ['required', Rule::in(InvoiceCalculator::ALLOWED_GST)],
        ]);

        return [
            'name' => trim($data['name']),
            'unit' => $data['unit'],
            'rate_paise' => Money::toPaise($data['rate']),
            'gst_rate' => $data['gst_rate'],
            'active' => $request->boolean('active', true),
        ];
    }
}
