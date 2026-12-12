<?php

namespace App\Pharmacy\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Pharmacy\Models\Batch;
use App\Pharmacy\Models\Product;
use App\Pharmacy\Support\ExpiryDate;
use App\Support\Money;
use App\Tenancy\TenantContext;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class StockController extends Controller
{
    public function index(): View
    {
        $batches = Batch::with('product')
            ->where('qty_in_stock', '>', 0)
            ->orderBy('expiry_date')->orderBy('id')
            ->paginate(40);

        return view('pharmacy.stock.index', ['batches' => $batches, 'today' => today()->toDateString()]);
    }

    public function create(Request $request): View
    {
        return view('pharmacy.stock.create', [
            'products' => Product::where('active', true)->orderBy('name')->get(['id', 'name', 'unit']),
            'selected' => $request->integer('product_id') ?: null,
        ]);
    }

    public function store(Request $request, TenantContext $tenants): RedirectResponse
    {
        $data = $request->validate([
            'product_id' => ['required', 'integer', Rule::exists('products', 'id')->where('tenant_id', $tenants->id())],
            'batch_no' => ['required', 'string', 'max:30'],
            'expiry' => ['required', 'regex:/^\d{4}-(0[1-9]|1[0-2])$/'],
            'qty' => ['required', 'integer', 'min:1', 'max:1000000'],
            'mrp' => ['required', 'numeric', 'gt:0', 'max:10000000'],
            'purchase_price' => ['nullable', 'numeric', 'min:0', 'max:10000000'],
        ]);

        $expiry = ExpiryDate::endOfMonth($data['expiry']);
        $batchNo = strtoupper(trim($data['batch_no']));

        DB::transaction(function () use ($data, $expiry, $batchNo) {
            $batch = Batch::where('product_id', $data['product_id'])->where('batch_no', $batchNo)->lockForUpdate()->first();

            if ($batch === null) {
                Batch::create([
                    'product_id' => $data['product_id'], 'batch_no' => $batchNo, 'expiry_date' => $expiry,
                    'mrp_paise' => Money::toPaise($data['mrp']),
                    'purchase_paise' => isset($data['purchase_price']) ? Money::toPaise($data['purchase_price']) : null,
                    'qty_in_stock' => (int) $data['qty'],
                ]);

                return;
            }

            if ($batch->expiry_date->toDateString() !== $expiry) {
                throw ValidationException::withMessages(['expiry' => __('pharmacy.batch_expiry_mismatch', ['expiry' => ExpiryDate::label($batch->expiry_date->toDateString())])]);
            }

            $batch->update([
                'qty_in_stock' => $batch->qty_in_stock + (int) $data['qty'],
                'mrp_paise' => Money::toPaise($data['mrp']),
                'purchase_paise' => isset($data['purchase_price']) ? Money::toPaise($data['purchase_price']) : $batch->purchase_paise,
            ]);
        });

        return redirect()->route('pharmacy.stock.index')->with('status', __('messages.saved'));
    }
}
