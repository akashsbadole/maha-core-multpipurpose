<?php

namespace App\Http\Controllers;

use App\Models\Invoice;
use App\Models\Party;
use App\Services\InvoiceService;
use App\Support\Gstin;
use App\Support\IndianStates;
use App\Support\InvoiceCalculator;
use App\Tenancy\TenantContext;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use InvalidArgumentException;

class InvoiceController extends Controller
{
    public function index(Request $request): View
    {
        $status = $request->query('status');
        $type = $request->query('type');
        $q = trim((string) $request->query('q', ''));

        $invoices = Invoice::with('party')
            ->when(in_array($status, [Invoice::STATUS_UNPAID, Invoice::STATUS_PARTIAL, Invoice::STATUS_PAID, Invoice::STATUS_VOID], true),
                fn ($query) => $query->where('invoices.status', $status))
            ->when(in_array($type, ['invoice','estimate','proforma'], true),
                fn ($query) => $query->where('invoices.document_type', $type))
            ->when($q !== '', function ($query) use ($q) {
                $like = '%'.addcslashes($q, '%_\\').'%';
                $query->where(fn ($w) => $w
                    ->where('invoices.number', 'like', $like)
                    ->orWhereHas('party', fn ($p) => $p->where('name', 'like', $like)));
            })
            ->latest('id')
            ->paginate(20)
            ->withQueryString();

        return view('invoices.index', ['invoices' => $invoices, 'status' => $status, 'q' => $q, 'type' => $type]);
    }

    public function create(Request $request): View
    {
        $selected = $request->integer('party_id') ?: null;
        $tenant = app(TenantContext::class)->get();
        $supplierState = filled($tenant?->gstin) && Gstin::isValid((string) $tenant->gstin)
            ? Gstin::stateCode((string) $tenant->gstin)
            : null;
        $selectedParty = $selected ? Party::find($selected) : null;
        $allowedThemes = ['default', 'minimal', 'colorful', 'modern', 'driving-school', 'composition'];
        $defaultTheme = $tenant?->default_invoice_theme;
        if (! in_array($defaultTheme, $allowedThemes, true)) {
            $defaultTheme = $tenant?->business_type === 'driving_school' ? 'driving-school' : 'default';
        }

        $items = \App\Models\Item::where('is_active', true)->orderBy('name')->get(['id','name','description','hsn_sac_code','unit','rate_paise','gst_percent']);

        return view('invoices.create', [
            'parties' => Party::orderBy('name')->get(['id', 'name', 'state_code', 'gstin']),
            'selected' => $selected,
            'states' => IndianStates::all(),
            'gstRegistered' => filled($tenant?->gstin),
            'defaultPlaceOfSupply' => $selectedParty?->state_code
                ?: (filled($selectedParty?->gstin) ? Gstin::stateCode((string) $selectedParty->gstin) : $supplierState),
            'defaultTheme' => $defaultTheme,
            'itemPresets' => $items,
        ]);
    }

    public function store(Request $request, InvoiceService $service, TenantContext $tenants): RedirectResponse
    {
        $tenantId = $tenants->id();

        $data = $request->validate([
            'party_id' => ['required', 'integer', Rule::exists('parties', 'id')->where('tenant_id', $tenantId)],
            'document_type' => ['nullable', 'string', Rule::in(['invoice', 'estimate', 'proforma'])],
            'issue_date' => ['required', 'date', 'before_or_equal:today'],
            'due_date' => ['nullable', 'date', 'after_or_equal:issue_date'],
            'notes' => ['nullable', 'string', 'max:500'],
            'tax_inclusive' => ['nullable', 'boolean'],
            'place_of_supply_code' => ['nullable', 'string', 'size:2', Rule::in(array_keys(IndianStates::all()))],
            'reverse_charge' => ['nullable', 'boolean'],
            'theme' => ['nullable', 'string', Rule::in(['default', 'minimal', 'colorful', 'modern', 'driving-school', 'composition'])],
            'lines' => ['required', 'array', 'min:1', 'max:50'],
            'lines.*.description' => ['required', 'string', 'max:200'],
            'lines.*.hsn_sac_code' => ['nullable', 'string', 'regex:/^\d{4}(?:\d{2}){0,2}$/'],
            'lines.*.qty' => ['required', 'numeric', 'gt:0', 'max:1000000'],
            'lines.*.rate' => ['required', 'numeric', 'min:0', 'max:100000000'],
            'lines.*.gst_rate' => ['required', Rule::in(InvoiceCalculator::ALLOWED_GST)],
            'lines.*.mrp_paise' => ['nullable', 'numeric', 'min:0', 'max:100000000'],
            'lines.*.unit' => ['nullable', 'string', 'max:20'],
        ]);

        // An unchecked checkbox is absent from the request; that means false.
        $data['tax_inclusive'] = $request->boolean('tax_inclusive');
        $data['reverse_charge'] = $request->boolean('reverse_charge');

        $party = Party::findOrFail($data['party_id']);
        try {
            $invoice = $service->create($party, $data);
        } catch (InvalidArgumentException $exception) {
            throw ValidationException::withMessages(['invoice' => $exception->getMessage()]);
        }

        return redirect()->route('invoices.show', $invoice)->with('status', __('messages.invoice_created'));
    }

    public function edit(Invoice $invoice, TenantContext $tenants): View|RedirectResponse
    {
        if ($invoice->status === Invoice::STATUS_VOID) {
            return redirect()->route('invoices.show', $invoice)->with('error', __('messages.invoice_void_cannot_edit'));
        }

        $invoice->load(['items', 'party']);

        $defaultTheme = $invoice->theme ?? ($tenants->get()?->business_type === 'driving_school' ? 'driving-school' : 'default');

        return view('invoices.edit', [
            'invoice' => $invoice,
            'parties' => Party::orderBy('name')->get(['id', 'name', 'state_code', 'gstin']),
            'selected' => $invoice->party_id,
            'states' => IndianStates::all(),
            'gstRegistered' => filled($tenants->get()?->gstin),
            'defaultTheme' => $defaultTheme,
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
            'place_of_supply_code' => ['nullable', 'string', 'size:2', Rule::in(array_keys(IndianStates::all()))],
            'reverse_charge' => ['nullable', 'boolean'],
            'theme' => ['nullable', 'string', Rule::in(['default', 'minimal', 'colorful', 'modern', 'driving-school', 'composition'])],
            'lines' => ['required', 'array', 'min:1', 'max:50'],
            'lines.*.description' => ['required', 'string', 'max:200'],
            'lines.*.hsn_sac_code' => ['nullable', 'string', 'regex:/^\d{4}(?:\d{2}){0,2}$/'],
            'lines.*.qty' => ['required', 'numeric', 'gt:0', 'max:1000000'],
            'lines.*.rate' => ['required', 'numeric', 'min:0', 'max:100000000'],
            'lines.*.gst_rate' => ['required', Rule::in(InvoiceCalculator::ALLOWED_GST)],
            'lines.*.mrp_paise' => ['nullable', 'numeric', 'min:0', 'max:100000000'],
            'lines.*.unit' => ['nullable', 'string', 'max:20'],
        ] : [
            'party_id' => ['nullable', 'integer', Rule::exists('parties', 'id')->where('tenant_id', $tenantId)],
            'issue_date' => ['nullable', 'date', 'before_or_equal:today'],
            'due_date' => ['nullable', 'date'],
            'notes' => ['nullable', 'string', 'max:500'],
            'tax_inclusive' => ['nullable', 'boolean'],
            'place_of_supply_code' => ['nullable', 'string', 'size:2', Rule::in(array_keys(IndianStates::all()))],
            'reverse_charge' => ['nullable', 'boolean'],
            'theme' => ['nullable', 'string', Rule::in(['default', 'minimal', 'colorful', 'modern', 'driving-school', 'composition'])],
            'lines' => ['nullable', 'array', 'min:1', 'max:50'],
            'lines.*.description' => ['nullable', 'string', 'max:200'],
            'lines.*.hsn_sac_code' => ['nullable', 'string', 'regex:/^\d{4}(?:\d{2}){0,2}$/'],
            'lines.*.qty' => ['nullable', 'numeric', 'gt:0', 'max:1000000'],
            'lines.*.rate' => ['nullable', 'numeric', 'min:0', 'max:100000000'],
            'lines.*.gst_rate' => ['nullable', Rule::in(InvoiceCalculator::ALLOWED_GST)],
            'lines.*.mrp_paise' => ['nullable', 'numeric', 'min:0', 'max:100000000'],
            'lines.*.unit' => ['nullable', 'string', 'max:20'],
        ];

        $data = $request->validate($rules);

        if (! $unpaid && filled($data['due_date'] ?? null)
            && Carbon::parse($data['due_date'])->lt($invoice->issue_date)) {
            throw ValidationException::withMessages(['due_date' => __('messages.due_after_issue')]);
        }

        if ($unpaid) {
            // An unchecked checkbox is absent from the request; that means false.
            $data['tax_inclusive'] = $request->boolean('tax_inclusive');
            $data['reverse_charge'] = $request->boolean('reverse_charge');
        }

        try {
            $service->update($invoice, $data);
        } catch (InvalidArgumentException $e) {
            return back()->withInput()->with('error', $e->getMessage());
        }

        return redirect()->route('invoices.show', $invoice)->with('status', __('messages.invoice_updated'));
    }

    public function show(Invoice $invoice, TenantContext $tenants): View
    {
        $invoice->load(['items', 'party', 'creditNotes', 'attachments']);
        $deliveries = \App\Models\InvoiceDelivery::where('invoice_id', $invoice->id)->latest('id')->limit(10)->get();
        $signedShareUrl = \Illuminate\Support\Facades\URL::temporarySignedRoute('share.invoice', now()->addDays(7), ['invoice' => $invoice->id]);

        return view('invoices.show', [
            'invoice' => $invoice,
            'tenant' => $tenants->get(),
            'deliveries' => $deliveries,
            'signedShareUrl' => $signedShareUrl,
        ]);
    }

    public function void(Invoice $invoice, InvoiceService $service): RedirectResponse
    {
        $ok = $service->void($invoice);

        return back()->with($ok ? 'status' : 'error', $ok ? __('messages.void_done') : __('messages.void_blocked'));
    }

    public function convertToInvoice(Invoice $invoice, InvoiceService $service): RedirectResponse
    {
        if (! $invoice->isEstimate()) {
            return back()->with('error', 'Only an estimate/proforma can be converted.');
        }
        if ($invoice->converted_to_id) {
            return redirect()->route('invoices.show', $invoice->converted_to_id)->with('status', 'Already converted to invoice.');
        }

        $invoice->loadMissing('items', 'party');
        $data = [
            'issue_date' => today()->toDateString(),
            'due_date' => $invoice->due_date?->toDateString(),
            'notes' => $invoice->notes,
            'tax_inclusive' => (bool) $invoice->tax_inclusive,
            'reverse_charge' => (bool) $invoice->reverse_charge,
            'place_of_supply_code' => $invoice->place_of_supply_code,
            'theme' => $invoice->theme,
            'document_type' => Invoice::TYPE_INVOICE,
            'converted_from_id' => $invoice->id,
            'lines' => $invoice->items->map(fn ($it) => [
                'description' => $it->description,
                'hsn_sac_code' => $it->hsn_sac_code,
                'unit' => $it->unit,
                'qty' => $it->qty,
                'rate' => ((int) $it->rate_paise) / 100,
                'gst_percent' => $it->gst_percent,
                'discount_percent' => $it->discount_percent ?? 0,
            ])->values()->all(),
        ];

        $new = $service->create($invoice->party, $data);
        $invoice->update(['converted_to_id' => $new->id]);

        return redirect()->route('invoices.show', $new)->with('status', 'Converted to invoice.');
    }
}
