<?php

namespace App\Pharmacy\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Pharmacy\Models\Batch;
use App\Pharmacy\Models\Product;
use App\Pharmacy\Models\SaleLine;
use App\Pharmacy\Support\ExpiryDate;
use App\Support\Money;
use App\Tenancy\TenantContext;
use Illuminate\Database\QueryException;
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
        // Show every batch (including qty 0 / expired) so zero and expired
        // batches stay manageable via edit/delete; ordered by expiry.
        $batches = Batch::with('product')
            ->orderBy('expiry_date')->orderBy('id')
            ->paginate(40)
            ->withQueryString();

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

        $apply = function () use ($data, $expiry, $batchNo) {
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
        };

        try {
            DB::transaction($apply);
        } catch (QueryException $e) {
            // Concurrent insert of the same (tenant, product, batch_no) won the
            // race and hit the unique index: retry once so the re-lock/merge
            // path adds the quantity to the now-existing batch.
            try {
                DB::transaction($apply);
            } catch (QueryException $e2) {
                return back()->withInput()->with('error', __('pharmacy.stock_create_conflict'));
            }
        }

        return redirect()->route('pharmacy.stock.index')->with('status', __('messages.saved'));
    }

    public function edit(Batch $batch): View
    {
        $batch->loadMissing('product');

        return view('pharmacy.stock.edit', [
            'batch' => $batch,
            'hasSales' => SaleLine::where('batch_id', $batch->id)->exists(),
        ]);
    }

    public function update(Request $request, Batch $batch): RedirectResponse
    {
        $data = $request->validate([
            'batch_no' => ['required', 'string', 'max:30'],
            'expiry' => ['required', 'regex:/^\d{4}-(0[1-9]|1[0-2])$/'],
            'qty' => ['required', 'integer', 'min:0', 'max:1000000'],
            'mrp' => ['required', 'numeric', 'gt:0', 'max:10000000'],
        ]);

        $expiry = ExpiryDate::endOfMonth($data['expiry']);
        $batchNo = strtoupper(trim($data['batch_no']));
        $qty = (int) $data['qty'];
        $mrpPaise = Money::toPaise($data['mrp']);

        try {
            DB::transaction(function () use ($batch, $batchNo, $expiry, $qty, $mrpPaise) {
                $locked = Batch::whereKey($batch->id)->lockForUpdate()->firstOrFail();
                $hasSales = SaleLine::where('batch_id', $locked->id)->exists();

                if ($hasSales) {
                    $lockedErrors = [];

                    if ($batchNo !== $locked->batch_no) {
                        $lockedErrors['batch_no'] = __('pharmacy.batch_sold_locked');
                    }
                    if ($expiry !== $locked->expiry_date->toDateString()) {
                        $lockedErrors['expiry'] = __('pharmacy.batch_sold_locked');
                    }
                    if ($qty !== $locked->qty_in_stock) {
                        $lockedErrors['qty'] = __('pharmacy.batch_sold_locked');
                    }

                    if ($lockedErrors !== []) {
                        throw ValidationException::withMessages($lockedErrors);
                    }

                    // Past SaleLines keep their snapshot MRP, so changing MRP
                    // here only affects future sales.
                    $locked->update(['mrp_paise' => $mrpPaise]);

                    return;
                }

                $duplicate = Batch::where('product_id', $locked->product_id)
                    ->where('batch_no', $batchNo)
                    ->whereKeyNot($locked->id)
                    ->first();

                if ($duplicate !== null) {
                    if ($duplicate->expiry_date->toDateString() === $expiry) {
                        throw ValidationException::withMessages(['batch_no' => __('pharmacy.batch_duplicate')]);
                    }

                    throw ValidationException::withMessages(['batch_no' => __('pharmacy.batch_expiry_mismatch', ['expiry' => ExpiryDate::label($duplicate->expiry_date->toDateString())])]);
                }

                $locked->update([
                    'batch_no' => $batchNo,
                    'expiry_date' => $expiry,
                    'qty_in_stock' => $qty,
                    'mrp_paise' => $mrpPaise,
                ]);
            });
        } catch (QueryException $e) {
            throw ValidationException::withMessages(['batch_no' => __('pharmacy.batch_duplicate')]);
        }

        return redirect()->route('pharmacy.stock.index')->with('status', __('messages.saved'));
    }

    public function destroy(Batch $batch): RedirectResponse
    {
        if (SaleLine::where('batch_id', $batch->id)->exists()) {
            return redirect()->route('pharmacy.stock.index')->with('error', __('pharmacy.batch_delete_blocked'));
        }

        $batch->delete();

        return redirect()->route('pharmacy.stock.index')->with('status', __('pharmacy.batch_deleted'));
    }
}
