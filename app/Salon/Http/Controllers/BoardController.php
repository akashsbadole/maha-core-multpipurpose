<?php

namespace App\Salon\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Models\Party;
use App\Support\Phone;
use App\Salon\Models\Appointment;
use App\Salon\Models\SalonPackage;
use App\Salon\Models\SalonProduct;
use App\Salon\Models\SalonService;
use App\Salon\Models\Staff;
use App\Salon\Services\AppointmentService;
use App\Salon\Services\LoyaltyService;
use App\Salon\Services\SalonRule;
use App\Salon\Support\AppointmentStatus;
use App\Tenancy\TenantContext;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use InvalidArgumentException;

class BoardController extends Controller
{
    public function __construct(
        private readonly AppointmentService $appointments,
        private readonly LoyaltyService $loyalty,
    ) {
    }

    public function index(Request $request): View
    {
        $date = (string) $request->query('date', today()->toDateString());
        $appointments = Appointment::with(['party', 'staff', 'lines.service'])
            ->whereDate('starts_at', $date)
            ->orderBy('starts_at')->orderBy('queue_seq')->get();

        return view('salon.board.index', [
            'date' => $date,
            'appointments' => $appointments,
            'parties' => Party::orderBy('name')->get(['id', 'name', 'phone']),
            'staff' => Staff::orderBy('name')->get(),
            'services' => SalonService::active()->orderBy('name')->get(),
            'packages' => SalonPackage::orderBy('name')->get(),
            'statuses' => AppointmentStatus::ALL,
            'products' => SalonProduct::active()->orderBy('name')->get(),
            'reviewLinks' => $appointments->mapWithKeys(fn ($a) => [$a->id => $this->appointments->reviewLink($a)]),
            'loyalty' => $appointments->pluck('party_id')->unique()
                ->mapWithKeys(fn ($pid) => [$pid => $this->loyalty->availableFor((int) $pid)]),
        ]);
    }

    public function book(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'party_id' => ['nullable', 'integer', Rule::exists('parties', 'id')->where('tenant_id', app(TenantContext::class)->id())],
            'customer_name' => ['nullable', 'string', 'max:120'],
            'customer_phone' => ['nullable', 'string', 'max:20'],
            'staff_id' => ['nullable', 'integer', Rule::exists('salon_staff', 'id')->where('tenant_id', app(TenantContext::class)->id())],
            'starts_at' => ['required', 'date'],
            'service_ids' => ['required', 'array', 'min:1'],
            'service_ids.*' => ['integer', Rule::exists('salon_services', 'id')->where('tenant_id', app(TenantContext::class)->id())],
            'walkin' => ['nullable', 'boolean'],
            'notes' => ['nullable', 'string', 'max:500'],
        ]);

        $partyId = app(\App\Services\PartyResolver::class)->resolve(
            $data['party_id'] ?? null,
            $data['customer_name'] ?? null,
            $data['customer_phone'] ?? null,
        )?->id;
        if (! $partyId) {
            throw ValidationException::withMessages(['party_id' => __('salon.customer_required')]);
        }

        try {
            $this->appointments->book(
                (int) $partyId,
                $data['staff_id'] ?? null,
                $data['starts_at'],
                $data['service_ids'],
                $request->boolean('walkin'),
                $data['notes'] ?? null,
            );
        } catch (InvalidArgumentException $e) {
            return back()->withInput()->with('error', $e->getMessage());
        }

        return back()->with('status', __('messages.saved'));
    }

    public function status(Request $request, Appointment $appointment): RedirectResponse
    {
        $data = $request->validate(['status' => ['required', Rule::in(AppointmentStatus::ALL)]]);

        try {
            $this->appointments->setStatus($appointment, $data['status']);
        } catch (SalonRule $e) {
            return back()->with('error', __('salon.rule_' . $e->key));
        }

        return back()->with('status', __('messages.saved'));
    }

    public function complete(Request $request, Appointment $appointment): RedirectResponse
    {
        $data = $request->validate([
            'cash' => ['nullable', 'numeric', 'min:0'],
            'upi' => ['nullable', 'numeric', 'min:0'],
            'redeem_points' => ['nullable', 'integer', 'min:0'],
        ]);

        try {
            $this->appointments->complete($appointment->id, $data['cash'] ?? 0, $data['upi'] ?? 0, (int) ($data['redeem_points'] ?? 0));
        } catch (SalonRule $e) {
            return back()->with('error', __('salon.rule_' . $e->key));
        } catch (InvalidArgumentException $e) {
            return back()->withInput()->with('error', $e->getMessage());
        }

        return back()->with('status', __('salon.completed'));
    }

    public function redeem(Request $request, Appointment $appointment): RedirectResponse
    {
        $data = $request->validate([
            'package_id' => ['required', 'integer', Rule::exists('salon_packages', 'id')->where('tenant_id', app(TenantContext::class)->id())],
            'service_id' => ['nullable', 'integer'],
        ]);

        try {
            $this->appointments->redeemPackage($appointment->id, (int) $data['package_id'], $data['service_id'] ?? null);
        } catch (InvalidArgumentException $e) {
            return back()->with('error', $e->getMessage());
        }

        return back()->with('status', __('messages.saved'));
    }

    public function addProduct(Request $request, Appointment $appointment): RedirectResponse
    {
        $data = $request->validate([
            'product_id' => ['required', 'integer', Rule::exists('salon_products', 'id')->where('tenant_id', app(TenantContext::class)->id())],
            'qty' => ['required', 'numeric', 'min:0.001'],
        ]);

        try {
            $this->appointments->addProductLine($appointment->id, (int) $data['product_id'], $data['qty']);
        } catch (InvalidArgumentException $e) {
            return back()->with('error', $e->getMessage());
        }

        return back()->with('status', __('messages.saved'));
    }
}
