<?php

namespace App\Society\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Society\Models\ChargeHead;
use App\Support\InvoiceCalculator;
use App\Support\Money;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class ChargeHeadController extends Controller
{
    public function index(): View
    {
        return view('society.charges.index', ['heads' => ChargeHead::orderBy('id')->get()]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:80'],
            'calc_type' => ['required', Rule::in(ChargeHead::TYPES)],
            'amount' => ['required', 'numeric', 'gt:0', 'max:10000000'],
            'gst_rate' => ['required', Rule::in(InvoiceCalculator::ALLOWED_GST)],
        ]);

        ChargeHead::create([
            'name' => $data['name'],
            'calc_type' => $data['calc_type'],
            'amount_paise' => Money::toPaise($data['amount']),
            'gst_rate' => $data['gst_rate'],
            'active' => true,
        ]);

        return back()->with('status', __('messages.saved'));
    }

    public function toggle(ChargeHead $head): RedirectResponse
    {
        $head->update(['active' => ! $head->active]);

        return back();
    }

    public function destroy(ChargeHead $head): RedirectResponse
    {
        $head->delete();

        return back()->with('status', __('messages.saved'));
    }
}
