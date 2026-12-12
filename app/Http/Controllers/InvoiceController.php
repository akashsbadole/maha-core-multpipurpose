<?php

namespace App\Http\Controllers;

use App\Models\Invoice;
use App\Models\Party;
use App\Services\InvoiceService;
use App\Support\InvoiceCalculator;
use App\Tenancy\TenantContext;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class InvoiceController extends Controller
{
    public function index(Request $request): View
    {
        $status = $request->query('status');

        $invoices = Invoice::with('party')
            ->when(in_array($status, [Invoice::STATUS_UNPAID, Invoice::STATUS_PARTIAL, Invoice::STATUS_PAID, Invoice::STATUS_VOID], true),
                fn ($q) => $q->where('status', $status))
            ->latest('id')
            ->paginate(20)
            ->withQueryString();

        return view('invoices.index', ['invoices' => $invoices, 'status' => $status]);
    }

    public function create(Request $request): View
    {
        $selected = $request->integer('party_id') ?: null;

        return view('invoices.create', [
            'parties' => Party::orderBy('name')->get(['id', 'name']),
            'selected' => $selected,
        ]);
    }

    public function store(Request $request, InvoiceService $service, TenantContext $tenants): RedirectResponse
    {
        $tenantId = $tenants->id();

        $data = $request->validate([
            'party_id' => ['required', 'integer', Rule::exists('parties', 'id')->where('tenant_id', $tenantId)],
            'issue_date' => ['required', 'date'],
            'due_date' => ['nullable', 'date', 'after_or_equal:issue_date'],
            'notes' => ['nullable', 'string', 'max:500'],
            'lines' => ['required', 'array', 'min:1', 'max:50'],
            'lines.*.description' => ['required', 'string', 'max:200'],
            'lines.*.qty' => ['required', 'numeric', 'gt:0', 'max:1000000'],
            'lines.*.rate' => ['required', 'numeric', 'min:0', 'max:100000000'],
            'lines.*.gst_rate' => ['required', Rule::in(InvoiceCalculator::ALLOWED_GST)],
        ]);

        $party = Party::findOrFail($data['party_id']);
        $invoice = $service->create($party, $data);

        return redirect()->route('invoices.show', $invoice)->with('status', __('messages.invoice_created'));
    }

    public function show(Invoice $invoice): View
    {
        $invoice->load(['items', 'party']);

        return view('invoices.show', [
            'invoice' => $invoice,
            'cgst' => intdiv($invoice->tax_paise, 2),
            'sgst' => $invoice->tax_paise - intdiv($invoice->tax_paise, 2),
        ]);
    }

    public function void(Invoice $invoice, InvoiceService $service): RedirectResponse
    {
        $ok = $service->void($invoice);

        return back()->with($ok ? 'status' : 'error', $ok ? __('messages.void_done') : __('messages.void_blocked'));
    }
}
