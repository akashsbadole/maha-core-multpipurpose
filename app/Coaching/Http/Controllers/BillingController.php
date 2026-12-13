<?php

namespace App\Coaching\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Models\Party;
use App\Coaching\Models\CoachingBill;
use App\Coaching\Services\BillingService;
use App\Tenancy\TenantContext;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class BillingController extends Controller
{
    public function __construct(private readonly BillingService $billing)
    {
    }

    public function index(): View
    {
        return view('coaching.billing.index', [
            'bills' => CoachingBill::with(['party', 'invoice'])->orderByDesc('period')->orderByDesc('id')->paginate(50),
            'parties' => Party::orderBy('name')->get(['id', 'name', 'phone']),
            'period' => today()->format('Y-m'),
        ]);
    }

    public function run(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'period' => ['required', 'date_format:Y-m'],
            'issue_date' => ['nullable', 'date'],
        ]);

        $result = $this->billing->generateMonthly($data['period'], $data['issue_date'] ?? null);

        return back()->with('status', __('coaching.billing_done', $result));
    }

    public function instalment(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'party_id' => ['required', 'integer', Rule::exists('parties', 'id')->where('tenant_id', app(TenantContext::class)->id())],
            'amount' => ['required', 'numeric', 'min:0.01'],
            'due_date' => ['required', 'date'],
            'issue_date' => ['nullable', 'date'],
            'description' => ['required', 'string', 'max:255'],
        ]);

        $party = Party::findOrFail($data['party_id']);
        $this->billing->chargeInstalment($party, $data['amount'], $data['due_date'], $data['description'], $data['issue_date'] ?? today()->toDateString());

        return back()->with('status', __('messages.saved'));
    }
}
