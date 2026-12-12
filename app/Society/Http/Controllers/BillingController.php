<?php

namespace App\Society\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Society\Models\BillRun;
use App\Society\Models\ChargeHead;
use App\Society\Models\Flat;
use App\Society\Services\BillingService;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class BillingController extends Controller
{
    public function index(): View
    {
        return view('society.billing.index', [
            'runs' => BillRun::latest('id')->limit(12)->get(),
            'activeHeads' => ChargeHead::where('active', true)->count(),
            'flatCount' => Flat::count(),
            'months' => __('society.months'),
        ]);
    }

    public function store(Request $request, BillingService $service): RedirectResponse
    {
        $data = $request->validate([
            'period' => ['required', 'regex:/^\d{4}-(0[1-9]|1[0-2])$/'],
            'issue_date' => ['required', 'date'],
            'due_date' => ['nullable', 'date', 'after_or_equal:issue_date'],
        ]);

        if (ChargeHead::where('active', true)->doesntExist()) {
            return back()->withInput()->with('error', __('society.no_charge_heads'));
        }

        try {
            $result = $service->generate($data['period'], $data['issue_date'], $data['due_date'] ?? null, __('society.months'));
        } catch (UniqueConstraintViolationException) {
            return back()->with('error', __('society.billing_conflict'));
        }

        return redirect()->route('society.billing.index')->with('billing_result', $result + ['period' => $data['period']]);
    }
}
