<?php

namespace App\Pharmacy\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Pharmacy\Models\Batch;
use App\Pharmacy\Models\Product;
use App\Pharmacy\Support\ExpiryDate;
use Illuminate\View\View;

class AlertController extends Controller
{
    public function index(): View
    {
        $today = today()->toDateString();
        $limit = today()->addDays(ExpiryDate::NEAR_DAYS)->toDateString();

        $expired = Batch::with('product')->where('qty_in_stock', '>', 0)->where('expiry_date', '<', $today)->orderBy('expiry_date')->get();
        $near = Batch::with('product')->where('qty_in_stock', '>', 0)->whereBetween('expiry_date', [$today, $limit])->orderBy('expiry_date')->get();

        $low = Product::withStock()
            ->where('products.active', true)
            ->where('products.reorder_level', '>', 0)
            ->orderBy('products.name')
            ->get()
            ->filter(fn ($p) => (int) $p->stock <= $p->reorder_level)
            ->values();

        return view('pharmacy.alerts.index', compact('expired', 'near', 'low'));
    }
}
