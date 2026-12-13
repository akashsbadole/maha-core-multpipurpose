<?php

namespace App\Gym\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Support\InvoiceCalculator;
use App\Support\Money;
use App\Gym\Models\Plan;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class PlanController extends Controller
{
    public function index(): View
    {
        return view('gym.plans.index', ['plans' => Plan::orderBy('duration_months')->paginate(50)]);
    }

    public function create(): View
    {
        return view('gym.plans.form', ['plan' => null]);
    }

    public function store(Request $request): RedirectResponse
    {
        Plan::create($this->validated($request));

        return redirect()->route('gym.plans.index')->with('status', __('messages.saved'));
    }

    public function edit(Plan $plan): View
    {
        return view('gym.plans.form', ['plan' => $plan]);
    }

    public function update(Request $request, Plan $plan): RedirectResponse
    {
        $plan->update($this->validated($request));

        return redirect()->route('gym.plans.index')->with('status', __('messages.saved'));
    }

    public function destroy(Plan $plan): RedirectResponse
    {
        if ($plan->memberships()->exists()) {
            return back()->with('error', __('gym.plan_delete_blocked'));
        }
        $plan->delete();

        return redirect()->route('gym.plans.index')->with('status', __('messages.saved'));
    }

    private function validated(Request $request): array
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:80'],
            'duration_months' => ['required', 'integer', 'min:1', 'max:120'],
            'price' => ['required', 'numeric', 'min:0'],
            'joining_fee' => ['nullable', 'numeric', 'min:0'],
            'gst_rate' => ['nullable', Rule::in(InvoiceCalculator::ALLOWED_GST)],
            'active' => ['nullable', 'boolean'],
        ]);

        return [
            'name' => trim($data['name']),
            'duration_months' => (int) $data['duration_months'],
            'price_paise' => Money::toPaise($data['price']),
            'joining_fee_paise' => Money::toPaise($data['joining_fee'] ?? 0),
            'gst_rate' => $data['gst_rate'] ?? '0',
            'active' => $request->boolean('active'),
        ];
    }
}
