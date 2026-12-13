<?php

namespace App\Salon\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Models\Payment;
use App\Salon\Models\Staff;
use App\Salon\Services\CommissionService;
use App\Salon\Services\SettingsService;
use App\Tenancy\TenantContext;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class CommissionController extends Controller
{
    public function __construct(
        private readonly CommissionService $commission,
        private readonly SettingsService $settings,
    ) {
    }

    public function index(Request $request): View
    {
        $from = (string) $request->query('from', today()->startOfMonth()->toDateString());
        $to = (string) $request->query('to', today()->toDateString());

        return view('salon.commission.index', [
            'from' => $from, 'to' => $to,
            'report' => $this->commission->report($from, $to),
            'staff' => Staff::orderBy('name')->get(),
            'settings' => $this->settings->current(),
        ]);
    }

    public function payout(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'staff_id' => ['required', 'integer', Rule::exists('salon_staff', 'id')->where('tenant_id', app(TenantContext::class)->id())],
            'amount' => ['required', 'numeric', 'min:0.01'],
            'method' => ['required', Rule::in(Payment::METHODS)],
            'paid_on' => ['nullable', 'date'],
        ]);

        $this->commission->payout(Staff::findOrFail($data['staff_id']), $data['amount'], $data['method'], $data['paid_on'] ?? null);

        return back()->with('status', __('salon.payout_done'));
    }

    public function settings(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'earn_points_per_rupee' => ['required', 'integer', 'min:0'],
            'redeem_paise_per_point' => ['required', 'integer', 'min:0'],
            'review_url' => ['nullable', 'string', 'max:500'],
        ]);

        $this->settings->update((int) $data['earn_points_per_rupee'], (int) $data['redeem_paise_per_point'], $data['review_url'] ?? null);

        return back()->with('status', __('messages.saved'));
    }
}
