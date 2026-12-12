<?php

namespace App\Http\Controllers;

use App\Models\Invoice;
use App\Models\Party;
use App\Models\Payment;
use App\Services\PaymentService;
use App\Support\Money;
use App\Tenancy\TenantContext;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class PaymentController extends Controller
{
    public function create(Party $party): View
    {
        return view('payments.create', [
            'party' => $party,
            'openInvoices' => Invoice::where('party_id', $party->id)->open()->orderBy('issue_date')->orderBy('id')->get(),
        ]);
    }

    public function store(Request $request, Party $party, PaymentService $service, TenantContext $tenants): RedirectResponse
    {
        $data = $request->validate([
            'amount' => ['required', 'numeric', 'gt:0', 'max:100000000'],
            'method' => ['required', Rule::in(Payment::METHODS)],
            'paid_on' => ['required', 'date', 'before_or_equal:today'],
            'reference' => ['nullable', 'string', 'max:60'],
            'notes' => ['nullable', 'string', 'max:500'],
            'invoice_id' => ['nullable', 'integer', Rule::exists('invoices', 'id')
                ->where('tenant_id', $tenants->id())->where('party_id', $party->id)],
        ]);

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
}
