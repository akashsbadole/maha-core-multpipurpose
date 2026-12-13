<?php

namespace App\Tailor\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Models\Payment;
use App\Tailor\Models\Setting;
use App\Tailor\Models\Worker;
use App\Tailor\Services\WageService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class WageController extends Controller
{
    public function __construct(private readonly WageService $wages)
    {
    }

    public function index(Request $request): View
    {
        $from = (string) $request->query('from', today()->startOfMonth()->toDateString());
        $to = (string) $request->query('to', today()->toDateString());

        return view('tailor.wages.index', [
            'from' => $from,
            'to' => $to,
            'totals' => $this->wages->totals($from, $to),
            'workers' => Worker::orderBy('name')->get(),
            'capacity' => Setting::singleton()->daily_capacity,
        ]);
    }

    public function payout(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'worker_id' => ['required', 'integer', Rule::exists('tailor_workers', 'id')->where('tenant_id', app(\App\Tenancy\TenantContext::class)->id())],
            'amount' => ['required', 'numeric', 'min:0.01'],
            'method' => ['required', Rule::in(Payment::METHODS)],
            'paid_on' => ['nullable', 'date'],
        ]);

        $worker = Worker::findOrFail($data['worker_id']);
        $this->wages->payout($worker, $data['amount'], $data['method'], $data['paid_on'] ?? null);

        return back()->with('status', __('tailor.payout_done'));
    }

    public function capacity(Request $request): RedirectResponse
    {
        $data = $request->validate(['daily_capacity' => ['required', 'integer', 'min:1', 'max:999']]);
        Setting::singleton()->update($data);

        return back()->with('status', __('messages.saved'));
    }
}
