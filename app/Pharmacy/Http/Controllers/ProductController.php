<?php

namespace App\Pharmacy\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Pharmacy\Models\Product;
use App\Pharmacy\Models\Refill;
use App\Pharmacy\Models\SaleLine;
use App\Support\InvoiceCalculator;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class ProductController extends Controller
{
    public function index(Request $request): View
    {
        $q = trim((string) $request->query('q', ''));

        $products = Product::withStock()
            ->when($q !== '', fn ($query) => $query->where('products.name', 'like', '%' . addcslashes($q, '%_\\') . '%'))
            ->orderBy('products.name')
            ->paginate(30)
            ->withQueryString();

        return view('pharmacy.products.index', ['products' => $products, 'q' => $q]);
    }

    public function create(): View
    {
        return view('pharmacy.products.form', ['product' => null]);
    }

    public function store(Request $request): RedirectResponse
    {
        Product::create($this->validated($request));

        return redirect()->route('pharmacy.products.index')->with('status', __('messages.saved'));
    }

    public function edit(Product $product): View
    {
        return view('pharmacy.products.form', ['product' => $product]);
    }

    public function update(Request $request, Product $product): RedirectResponse
    {
        $product->update($this->validated($request, $product));

        return redirect()->route('pharmacy.products.index')->with('status', __('messages.saved'));
    }

    public function destroy(Product $product): RedirectResponse
    {
        $inUse = $product->batches()->exists()
            || SaleLine::where('product_id', $product->id)->exists()
            || Refill::where('product_id', $product->id)->exists();

        if ($inUse) {
            return redirect()->route('pharmacy.products.index')->with('error', __('pharmacy.product_delete_blocked'));
        }

        $product->delete();

        return redirect()->route('pharmacy.products.index')->with('status', __('pharmacy.product_deleted'));
    }

    /** @return array<string,mixed> */
    private function validated(Request $request, ?Product $current = null): array
    {
        $tenantId = app(\App\Tenancy\TenantContext::class)->id();

        $data = $request->validate([
            'name' => ['required', 'string', 'max:150',
                Rule::unique('products', 'name')->where('tenant_id', $tenantId)->ignore($current?->id)],
            'unit' => ['required', Rule::in(Product::UNITS)],
            'gst_rate' => ['required', Rule::in(InvoiceCalculator::ALLOWED_GST)],
            'reorder_level' => ['nullable', 'integer', 'min:0', 'max:100000'],
            'active' => ['nullable', 'boolean'],
        ]);

        return [
            'name' => trim($data['name']),
            'unit' => $data['unit'],
            'gst_rate' => $data['gst_rate'],
            'reorder_level' => (int) ($data['reorder_level'] ?? 0),
            'active' => $request->boolean('active', true),
        ];
    }
}
