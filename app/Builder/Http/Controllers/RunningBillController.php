<?php

namespace App\Builder\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Builder\Models\Milestone;
use App\Builder\Models\RunningBill;
use App\Builder\Services\RunningBillService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use InvalidArgumentException;

class RunningBillController extends Controller
{
    public function __construct(private readonly RunningBillService $service)
    {
    }

    public function store(Request $request, Milestone $milestone): RedirectResponse
    {
        $data = $request->validate([
            'on_date' => ['required', 'date'],
            'qty_done' => ['required', 'numeric', 'min:0'],
            'amount' => ['required', 'numeric', 'min:0.01'],
            'gst_rate' => ['nullable', Rule::in(\App\Support\InvoiceCalculator::ALLOWED_GST)],
            'notes' => ['nullable', 'string', 'max:1000'],
        ]);

        try {
            $this->service->record($milestone, $data['on_date'], $data['qty_done'], $data['amount'], $data['notes'] ?? null, $data['gst_rate'] ?? '0');
        } catch (InvalidArgumentException $e) {
            return back()->with('error', $e->getMessage());
        }

        return back()->with('status', __('messages.saved'));
    }

    public function invoice(Request $request, RunningBill $bill): RedirectResponse
    {
        $data = $request->validate(['issue_date' => ['required', 'date']]);

        try {
            $this->service->invoiceEntry($bill, $data['issue_date']);
        } catch (InvalidArgumentException $e) {
            return back()->with('error', $e->getMessage());
        }

        return back()->with('status', __('messages.saved'));
    }
}
