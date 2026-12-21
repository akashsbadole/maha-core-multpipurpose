<?php

namespace App\Http\Controllers;

use App\Models\Invoice;
use App\Models\Party;
use App\Models\RecurringInvoice;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class RecurringInvoiceController extends Controller
{
    public function index(): View
    {
        $items = RecurringInvoice::with('party')->orderByDesc('id')->paginate(30);
        $parties = Party::orderBy('name')->get(['id', 'name']);
        return view('recurring-invoices.index', compact('items', 'parties'));
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'party_id' => ['nullable', 'integer', 'exists:parties,id'],
            'name' => ['required', 'string', 'max:120'],
            'frequency' => ['required', 'in:monthly,weekly'],
            'next_run_on' => ['required', 'date'],
            'ends_on' => ['nullable', 'date', 'after_or_equal:next_run_on'],
            'invoice_id' => ['nullable', 'integer', 'exists:invoices,id'],
        ]);

        if (empty($data['invoice_id']) && empty($data['party_id'])) {
            return back()->withInput()->with('error', 'Select a customer or an invoice to copy from.');
        }

        $payload = [
            'lines' => [],
            'notes' => null,
            'tax_inclusive' => false,
            'place_of_supply_code' => null,
            'theme' => null,
        ];

        if (! empty($data['invoice_id'])) {
            $inv = Invoice::with('items')->find($data['invoice_id']);
            if ($inv) {
                $data['party_id'] = $inv->party_id;
                $payload = [
                    'lines' => $inv->items->map(fn ($it) => [
                        'description' => $it->description,
                        'hsn_sac_code' => $it->hsn_sac_code,
                        'unit' => $it->unit,
                        'qty' => $it->qty,
                        'rate' => ((int) $it->rate_paise) / 100,
                        'gst_percent' => $it->gst_percent,
                        'discount_percent' => $it->discount_percent ?? 0,
                    ])->values()->all(),
                    'notes' => $inv->notes,
                    'tax_inclusive' => (bool) $inv->tax_inclusive,
                    'reverse_charge' => (bool) $inv->reverse_charge,
                    'place_of_supply_code' => $inv->place_of_supply_code,
                    'theme' => $inv->theme,
                ];
            }
        }

        if (empty($payload['lines'])) {
            return back()->withInput()->with('error', 'Select an existing invoice to copy lines from (minimal recurring setup).');
        }

        RecurringInvoice::create([
            'party_id' => $data['party_id'],
            'name' => $data['name'],
            'frequency' => $data['frequency'],
            'next_run_on' => $data['next_run_on'],
            'ends_on' => $data['ends_on'] ?? null,
            'is_active' => true,
            'payload' => $payload,
        ]);

        return back()->with('status', 'Recurring invoice saved.');
    }

    public function update(Request $request, RecurringInvoice $recurringInvoice): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'frequency' => ['required', 'in:monthly,weekly'],
            'next_run_on' => ['required', 'date'],
            'ends_on' => ['nullable', 'date', 'after_or_equal:next_run_on'],
            'is_active' => ['nullable', 'boolean'],
        ]);
        $data['is_active'] = $request->boolean('is_active');
        $recurringInvoice->update($data);
        return back()->with('status', 'Recurring invoice updated.');
    }

    public function toggle(RecurringInvoice $recurringInvoice): RedirectResponse
    {
        $recurringInvoice->update(['is_active' => ! $recurringInvoice->is_active]);
        return back()->with('status', 'Recurring invoice updated.');
    }

    public function destroy(RecurringInvoice $recurringInvoice): RedirectResponse
    {
        $recurringInvoice->delete();
        return back()->with('status', 'Recurring invoice deleted.');
    }
}
