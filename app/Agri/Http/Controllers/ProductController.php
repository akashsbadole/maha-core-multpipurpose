<?php

namespace App\Agri\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Models\Party;
use App\Support\InvoiceCalculator;
use App\Support\Money;
use App\Agri\Models\Product;
use App\Agri\Models\Purchase;
use App\Agri\Services\PurchaseService;
use App\Tenancy\TenantContext;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class ProductController extends Controller
{
    public function index(): View
    {
        return view('agri.products.index', [
            'products' => Product::orderBy('name')->orderBy('batch_no')->paginate(50),
            'companies' => Party::orderBy('name')->get(['id', 'name', 'phone']),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:150'],
            'category' => ['required', Rule::in(Product::CATEGORIES)],
            'batch_no' => ['required', 'string', 'max:80'],
            'expiry_on' => ['nullable', 'date'],
            'gst_rate' => ['nullable', Rule::in(InvoiceCalculator::ALLOWED_GST)],
            'rate' => ['required', 'numeric', 'min:0'],
            'qty_in_stock' => ['nullable', 'numeric', 'min:0'],
        ]);

        Product::create([
            'name' => trim($data['name']),
            'category' => $data['category'],
            'batch_no' => trim($data['batch_no']),
            'expiry_on' => $data['expiry_on'] ?? null,
            'gst_rate' => $data['gst_rate'] ?? '0',
            'rate_paise' => Money::toPaise($data['rate']),
            'qty_in_stock' => $data['qty_in_stock'] ?? 0,
            'active' => true,
        ]);

        return back()->with('status', __('messages.saved'));
    }

    public function purchase(Request $request, PurchaseService $service): RedirectResponse
    {
        $data = $request->validate([
            'company_party_id' => ['required', 'integer', Rule::exists('parties', 'id')->where('tenant_id', app(TenantContext::class)->id())],
            'name' => ['required', 'string', 'max:150'],
            'category' => ['required', Rule::in(Product::CATEGORIES)],
            'batch_no' => ['required', 'string', 'max:80'],
            'expiry_on' => ['nullable', 'date'],
            'gst_rate' => ['nullable', Rule::in(InvoiceCalculator::ALLOWED_GST)],
            'rate' => ['required', 'numeric', 'min:0'],
            'qty' => ['required', 'numeric', 'min:0.001'],
            'company_invoice_no' => ['nullable', 'string', 'max:100'],
            'received_on' => ['required', 'date'],
        ]);

        $company = Party::findOrFail($data['company_party_id']);
        $service->record($company, [
            'name' => $data['name'], 'category' => $data['category'], 'batch_no' => $data['batch_no'],
            'expiry_on' => $data['expiry_on'] ?? null, 'gst_rate' => $data['gst_rate'] ?? '0', 'rate' => $data['rate'],
        ], $data['qty'], $data['company_invoice_no'] ?? null, $data['received_on']);

        return back()->with('status', __('messages.saved'));
    }

    public function destroy(Product $product): RedirectResponse
    {
        if (Purchase::where('product_id', $product->id)->exists()) {
            $product->update(['active' => false]);

            return back()->with('status', __('agri.product_deactivated'));
        }
        $product->delete();

        return back()->with('status', __('messages.saved'));
    }
}
