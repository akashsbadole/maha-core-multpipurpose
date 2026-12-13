<?php

namespace App\Salon\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Support\InvoiceCalculator;
use App\Support\Money;
use App\Salon\Models\SalonProduct;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class ProductController extends Controller
{
    public function index(): View
    {
        return view('salon.products.index', ['products' => SalonProduct::orderBy('name')->paginate(50)]);
    }

    public function store(Request $request): RedirectResponse
    {
        SalonProduct::create($this->validated($request));

        return back()->with('status', __('messages.saved'));
    }

    public function update(Request $request, SalonProduct $product): RedirectResponse
    {
        $product->update($this->validated($request));

        return back()->with('status', __('messages.saved'));
    }

    public function destroy(SalonProduct $product): RedirectResponse
    {
        if ($product->lines()->exists()) {
            $product->update(['active' => false]);

            return back()->with('status', __('salon.product_deactivated'));
        }
        $product->delete();

        return back()->with('status', __('messages.saved'));
    }

    private function validated(Request $request): array
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:150'],
            'price' => ['required', 'numeric', 'min:0'],
            'gst_rate' => ['nullable', Rule::in(InvoiceCalculator::ALLOWED_GST)],
            'qty_in_stock' => ['nullable', 'numeric', 'min:0'],
            'active' => ['nullable', 'boolean'],
        ]);

        return [
            'name' => trim($data['name']),
            'price_paise' => Money::toPaise($data['price']),
            'gst_rate' => $data['gst_rate'] ?? '0',
            'qty_in_stock' => $data['qty_in_stock'] ?? 0,
            'active' => $request->boolean('active', true),
        ];
    }
}
