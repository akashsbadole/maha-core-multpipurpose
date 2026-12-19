<?php

namespace App\Http\Controllers;

use App\Models\Invoice;
use App\Models\Party;
use App\Models\Payment;
use App\Models\PaymentAllocation;
use App\Services\PaymentService;
use App\Support\Money;
use App\Tenancy\TenantContext;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class PaymentController extends Controller
{
    public function index(Party $party): View
    {
        $payments = Payment::where('party_id', $party->id)
            ->orderByDesc('paid_on')
            ->orderByDesc('id')
            ->paginate(20)
            ->withQueryString();

        return view('payments.index', ['party' => $party, 'payments' => $payments]);
    }

    public function create(Request $request, Party $party): View
    {
        $selectedInvoiceId = $request->integer('invoice_id') ?: null;

        return view('payments.create', [
            'party' => $party,
            'openInvoices' => Invoice::where('party_id', $party->id)->open()->orderBy('issue_date')->orderBy('id')->get(),
            'selectedInvoiceId' => $selectedInvoiceId,
        ]);
    }

    public function store(Request $request, Party $party, PaymentService $service, TenantContext $tenants): RedirectResponse
    {
        $this->normalizeAmount($request);

        $data = $request->validate($this->rules($tenants, $party));

        $this->ensureInvoiceOpen($data['invoice_id'] ?? null, $party, null);

        $service->record(
            $party,
            Money::toPaise($data['amount']),
            [
                'method' => $data['method'],
                'paid_on' => $data['paid_on'],
                'reference' => $data['reference'] ?? null,
                'notes' => $data['notes'] ?? null,
            ],
            isset($data['invoice_id']) ? (int) $data['invoice_id'] : null,
        );

        return redirect()->route('parties.show', $party)->with('status', __('messages.payment_recorded'));
    }

    public function edit(Payment $payment): View
    {
        $party = $payment->party;
        $allocatedInvoiceIds = PaymentAllocation::where('payment_id', $payment->id)->pluck('invoice_id');

        $openInvoices = Invoice::where('party_id', $party->id)
            ->where(fn ($q) => $q->open()->orWhereIn('invoices.id', $allocatedInvoiceIds))
            ->orderBy('issue_date')->orderBy('id')->get();

        return view('payments.edit', [
            'party' => $party,
            'payment' => $payment,
            'openInvoices' => $openInvoices,
            'selectedInvoiceId' => $allocatedInvoiceIds->count() === 1 ? (int) $allocatedInvoiceIds->first() : null,
        ]);
    }

    public function update(Request $request, Payment $payment, PaymentService $service, TenantContext $tenants): RedirectResponse
    {
        $party = $payment->party;

        $this->normalizeAmount($request);

        $data = $request->validate($this->rules($tenants, $party));

        $this->ensureInvoiceOpen($data['invoice_id'] ?? null, $party, $payment);

        $service->update(
            $payment,
            Money::toPaise($data['amount']),
            [
                'method' => $data['method'],
                'paid_on' => $data['paid_on'],
                'reference' => $data['reference'] ?? null,
                'notes' => $data['notes'] ?? null,
            ],
            isset($data['invoice_id']) ? (int) $data['invoice_id'] : null,
        );

        return redirect()->route('payments.index', $party)->with('status', __('messages.saved'));
    }

    public function destroy(Payment $payment, PaymentService $service): RedirectResponse
    {
        $party = $payment->party;

        $service->reverse($payment);

        return redirect()->route('payments.index', $party)->with('status', __('messages.payment_deleted'));
    }

    /** Accept amount_paise as an alias for the rupee `amount` form field. */
    private function normalizeAmount(Request $request): void
    {
        if (! filled($request->input('amount')) && filled($request->input('amount_paise'))) {
            $request->merge(['amount' => Money::rupees((int) $request->input('amount_paise'))]);
        }
    }

    /** @return array<string, mixed> */
    private function rules(TenantContext $tenants, Party $party): array
    {
        return [
            'amount' => ['required', 'numeric', 'gt:0', 'max:100000000'],
            'method' => ['required', Rule::in(Payment::METHODS)],
            'paid_on' => ['required', 'date', 'before_or_equal:today'],
            'reference' => ['nullable', 'string', 'max:60'],
            'notes' => ['nullable', 'string', 'max:500'],
            'invoice_id' => ['nullable', 'integer', Rule::exists('invoices', 'id')
                ->where('tenant_id', $tenants->id())->where('party_id', $party->id)],
        ];
    }

    /**
     * A chosen invoice must be open — no silent fallback to other invoices.
     * On update the invoice this payment itself paid off counts as open,
     * because reversing this payment re-opens it.
     */
    private function ensureInvoiceOpen(mixed $invoiceId, Party $party, ?Payment $payment): void
    {
        if (! filled($invoiceId)) {
            return;
        }

        $invoice = Invoice::where('party_id', $party->id)->find((int) $invoiceId);

        $isOpen = $invoice !== null && in_array($invoice->status, [Invoice::STATUS_UNPAID, Invoice::STATUS_PARTIAL], true);

        $allocatedToThisPayment = $payment !== null && PaymentAllocation::where('payment_id', $payment->id)
            ->where('invoice_id', (int) $invoiceId)->exists();

        if (! $isOpen && ! $allocatedToThisPayment) {
            throw ValidationException::withMessages(['invoice_id' => __('messages.payment_invoice_not_open')]);
        }
    }
}
