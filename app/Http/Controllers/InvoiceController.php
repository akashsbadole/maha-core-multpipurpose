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
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use InvalidArgumentException;

class InvoiceController extends Controller
{
    public function index(Request $request): View
    {
        $status = $request->query('status');
        $q = trim((string) $request->query('q', ''));

        $invoices = Invoice::with('party')
            ->when(in_array($status, [Invoice::STATUS_UNPAID, Invoice::STATUS_PARTIAL, Invoice::STATUS_PAID, Invoice::STATUS_VOID], true),
                fn ($query) => $query->where('invoices.status', $status))
            ->when($q !== '', function ($query) use ($q) {
                $like = '%' . addcslashes($q, '%_\\') . '%';
                $query->where(fn ($w) => $w
                    ->where('invoices.number', 'like', $like)
                    ->orWhereHas('party', fn ($p) => $p->where('name', 'like', $like)));
            })
            ->latest('id')
            ->paginate(20)
            ->withQueryString();

        return view('invoices.index', ['invoices' => $invoices, 'status' => $status, 'q' => $q]);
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
            'issue_date' => ['required', 'date', 'before_or_equal:today'],
            'due_date' => ['nullable', 'date', 'after_or_equal:issue_date'],
            'notes' => ['nullable', 'string', 'max:500'],
            'tax_inclusive' => ['nullable', 'boolean'],
            'lines' => ['required', 'array', 'min:1', 'max:50'],
            'lines.*.description' => ['required', 'string', 'max:200'],
            'lines.*.qty' => ['required', 'numeric', 'gt:0', 'max:1000000'],
            'lines.*.rate' => ['required', 'numeric', 'min:0', 'max:100000000'],
            'lines.*.gst_rate' => ['required', Rule::in(InvoiceCalculator::ALLOWED_GST)],
        ]);

        // An unchecked checkbox is absent from the request; that means false.
        $data['tax_inclusive'] = $request->boolean('tax_inclusive');

        $party = Party::findOrFail($data['party_id']);
        $invoice = $service->create($party, $data);

        return redirect()->route('invoices.show', $invoice)->with('status', __('messages.invoice_created'));
    }

    public function edit(Invoice $invoice): View|RedirectResponse
    {
        if ($invoice->status === Invoice::STATUS_VOID) {
            return redirect()->route('invoices.show', $invoice)->with('error', __('messages.invoice_void_cannot_edit'));
        }

        $invoice->load(['items', 'party']);

        return view('invoices.edit', [
            'invoice' => $invoice,
            'parties' => Party::orderBy('name')->get(['id', 'name']),
            'selected' => $invoice->party_id,
        ]);
    }

    public function update(Request $request, Invoice $invoice, InvoiceService $service, TenantContext $tenants): RedirectResponse
    {
        if ($invoice->status === Invoice::STATUS_VOID) {
            return redirect()->route('invoices.show', $invoice)->with('error', __('messages.invoice_void_cannot_edit'));
        }

        $tenantId = $tenants->id();
        $unpaid = (int) $invoice->paid_paise === 0;

        $rules = $unpaid ? [
            'party_id' => ['required', 'integer', Rule::exists('parties', 'id')->where('tenant_id', $tenantId)],
            'issue_date' => ['required', 'date', 'before_or_equal:today'],
            'due_date' => ['nullable', 'date', 'after_or_equal:issue_date'],
            'notes' => ['nullable', 'string', 'max:500'],
            'tax_inclusive' => ['nullable', 'boolean'],
            'lines' => ['required', 'array', 'min:1', 'max:50'],
            'lines.*.description' => ['required', 'string', 'max:200'],
            'lines.*.qty' => ['required', 'numeric', 'gt:0', 'max:1000000'],
            'lines.*.rate' => ['required', 'numeric', 'min:0', 'max:100000000'],
            'lines.*.gst_rate' => ['required', Rule::in(InvoiceCalculator::ALLOWED_GST)],
        ] : [
            'party_id' => ['nullable', 'integer', Rule::exists('parties', 'id')->where('tenant_id', $tenantId)],
            'issue_date' => ['nullable', 'date', 'before_or_equal:today'],
            'due_date' => ['nullable', 'date'],
            'notes' => ['nullable', 'string', 'max:500'],
            'tax_inclusive' => ['nullable', 'boolean'],
            'lines' => ['nullable', 'array', 'min:1', 'max:50'],
            'lines.*.description' => ['nullable', 'string', 'max:200'],
            'lines.*.qty' => ['nullable', 'numeric', 'gt:0', 'max:1000000'],
            'lines.*.rate' => ['nullable', 'numeric', 'min:0', 'max:100000000'],
            'lines.*.gst_rate' => ['nullable', Rule::in(InvoiceCalculator::ALLOWED_GST)],
        ];

        $data = $request->validate($rules);

        if (! $unpaid && filled($data['due_date'] ?? null)
            && \Illuminate\Support\Carbon::parse($data['due_date'])->lt($invoice->issue_date)) {
            throw ValidationException::withMessages(['due_date' => __('messages.due_after_issue')]);
        }

        if ($unpaid) {
            // An unchecked checkbox is absent from the request; that means false.
            $data['tax_inclusive'] = $request->boolean('tax_inclusive');
        }

        try {
            $service->update($invoice, $data);
        } catch (InvalidArgumentException $e) {
            return back()->withInput()->with('error', $e->getMessage());
        }

        return redirect()->route('invoices.show', $invoice)->with('status', __('messages.invoice_updated'));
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
