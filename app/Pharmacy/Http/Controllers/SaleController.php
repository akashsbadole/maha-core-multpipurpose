<?php

namespace App\Pharmacy\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Models\Invoice;
use App\Models\Party;
use App\Pharmacy\Models\Product;
use App\Pharmacy\Models\SaleLine;
use App\Pharmacy\Services\InsufficientStock;
use App\Pharmacy\Services\SaleService;
use App\Tenancy\TenantContext;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class SaleController extends Controller
{
    public function index(): View
    {
        // Both models are tenant-scoped, so this subquery only returns
        // pharmacy sale lines (and invoices) for the current tenant.
        $invoices = Invoice::with('party')
            ->whereIn('id', SaleLine::query()->select('sale_lines.invoice_id')->distinct())
            ->orderByDesc('issue_date')->orderByDesc('id')
            ->paginate(30)
            ->withQueryString();

        return view('pharmacy.sales.index', ['invoices' => $invoices]);
    }

    public function create(SaleService $sales): View
    {
        $products = Product::withStock()
            ->where('products.active', true)
            ->orderBy('products.name')
            ->get()
            ->filter(fn ($p) => (int) $p->stock > 0)
            ->map(fn ($p) => [
                'id' => $p->id, 'name' => $p->name, 'unit' => $p->unit,
                'stock' => (int) $p->stock, 'mrp_paise' => (int) $p->next_mrp_paise,
            ])->values();

        return view('pharmacy.sales.create', [
            'products' => $products,
            'parties' => Party::where('name', '<>', SaleService::WALK_IN_NAME)->orderBy('name')->get(['id', 'name', 'phone']),
        ]);
    }

    public function store(Request $request, SaleService $sales, TenantContext $tenants): RedirectResponse
    {
        $tenantId = $tenants->id();

        $data = $request->validate([
            'party_id' => ['nullable', 'integer', Rule::exists('parties', 'id')->where('tenant_id', $tenantId)],
            'payment_mode' => ['required', Rule::in(['cash', 'upi', 'credit'])],
            'due_date' => ['nullable', 'date'],
            'lines' => ['required', 'array', 'min:1', 'max:60'],
            'lines.*.product_id' => ['required', 'integer', Rule::exists('products', 'id')->where('tenant_id', $tenantId)],
            'lines.*.qty' => ['required', 'integer', 'min:1', 'max:10000'],
            'lines.*.refill_days' => ['nullable', 'integer', 'min:1', 'max:365'],
        ]);

        if ($data['payment_mode'] === 'credit' && empty($data['party_id'])) {
            throw ValidationException::withMessages(['party_id' => __('pharmacy.credit_needs_customer')]);
        }

        try {
            $invoice = $sales->sell(
                filled($data['party_id'] ?? null) ? Party::findOrFail($data['party_id']) : null,
                array_values($data['lines']),
                $data['payment_mode'],
                $data['due_date'] ?? null,
            );
        } catch (InsufficientStock $e) {
            throw ValidationException::withMessages(['lines' => __('pharmacy.insufficient_stock', ['product' => $e->productName, 'available' => $e->available])]);
        }

        return redirect()->route('invoices.show', $invoice)->with('status', __('pharmacy.sale_done'));
    }
}
