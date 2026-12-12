<?php

namespace App\Retail\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Models\Invoice;
use App\Models\Party;
use App\Retail\Models\Item;
use App\Retail\Services\BillingRule;
use App\Retail\Services\BillService;
use App\Services\WalkInCustomer;
use App\Support\InvoiceCalculator;
use App\Support\Money;
use App\Support\Phone;
use App\Tenancy\TenantContext;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class BillController extends Controller
{
    /** @var array<int,string> */
    private const STATUSES = [Invoice::STATUS_UNPAID, Invoice::STATUS_PARTIAL, Invoice::STATUS_PAID, Invoice::STATUS_VOID];

    public function index(Request $request): View
    {
        $q = trim((string) $request->query('q', ''));
        $status = $request->query('status');
        $status = in_array($status, self::STATUSES, true) ? $status : null;

        $bills = Invoice::with('party')
            ->when($status !== null, fn ($query) => $query->where('status', $status))
            ->when($q !== '', fn ($query) => $query->where(function ($query) use ($q) {
                // Escape LIKE wildcards with '!' (not '\', which SQLite does
                // not treat as the default escape): valid on SQLite + MySQL.
                $like = '%' . str_replace(['!', '%', '_'], ['!!', '!%', '!_'], $q) . '%';
                $query->whereRaw("invoices.number LIKE ? ESCAPE '!'", [$like])
                    ->orWhereHas('party', fn ($party) => $party->whereRaw("name LIKE ? ESCAPE '!'", [$like]));
            }))
            ->latest('id')
            ->paginate(20)
            ->withQueryString();

        return view('retail.bills.index', [
            'bills' => $bills,
            'invoices' => $bills,
            'q' => $q,
            'status' => $status,
            'statuses' => self::STATUSES,
        ]);
    }

    public function create(): View
    {
        return view('retail.bill.create', [
            'parties' => Party::where('name', '<>', WalkInCustomer::NAME)->orderBy('name')->get(['id', 'name', 'phone']),
            'items' => Item::where('active', true)->orderBy('name')->get()
                ->map(fn (Item $i) => ['name' => $i->name, 'unit' => $i->unit, 'rate' => Money::rupees($i->rate_paise), 'gst' => (string) (float) $i->gst_rate])
                ->values(),
        ]);
    }

    public function store(Request $request, BillService $service, TenantContext $tenants): RedirectResponse
    {
        $data = $request->validate([
            'party_id' => ['nullable', 'integer', Rule::exists('parties', 'id')->where('tenant_id', $tenants->id())],
            'new_customer_name' => ['nullable', 'string', 'max:120'],
            'new_customer_phone' => ['nullable', 'string', 'max:20'],
            'prices_include_gst' => ['nullable', 'boolean'],
            'received' => ['required', 'numeric', 'min:0', 'max:1000000000'],
            'method' => ['required', Rule::in(['cash', 'upi'])],
            'due_date' => ['nullable', 'date', 'after_or_equal:today'],
            'lines' => ['required', 'array', 'min:1', 'max:60'],
            'lines.*.description' => ['required', 'string', 'max:200'],
            'lines.*.qty' => ['required', 'numeric', 'gt:0', 'max:1000000'],
            'lines.*.rate' => ['required', 'numeric', 'min:0', 'max:100000000'],
            'lines.*.gst_rate' => ['required', Rule::in(InvoiceCalculator::ALLOWED_GST)],
        ]);

        $newPhone = null;
        if (filled($data['new_customer_phone'] ?? null)) {
            $newPhone = Phone::normalize($data['new_customer_phone']);
            if ($newPhone === null) {
                throw ValidationException::withMessages(['new_customer_phone' => __('messages.phone_invalid')]);
            }
        }

        try {
            $invoice = DB::transaction(function () use ($data, $newPhone, $request, $service) {
                $party = null;

                if (filled($data['party_id'] ?? null)) {
                    $party = Party::findOrFail($data['party_id']);
                } elseif (filled($data['new_customer_name'] ?? null)) {
                    $party = ($newPhone !== null ? Party::where('phone', $newPhone)->first() : null)
                        ?? Party::create(['name' => trim($data['new_customer_name']), 'phone' => $newPhone]);
                }

                return $service->create(
                    $party,
                    array_values($data['lines']),
                    $request->boolean('prices_include_gst'),
                    Money::toPaise($data['received']),
                    $data['method'],
                    $data['due_date'] ?? null,
                );
            });
        } catch (BillingRule $e) {
            throw ValidationException::withMessages(['received' => __('retail.rule_' . $e->key)]);
        }

        return redirect()->route('invoices.show', $invoice)->with('status', __('retail.bill_done'));
    }
}
