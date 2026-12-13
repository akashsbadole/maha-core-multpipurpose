<?php

namespace App\Salon\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Models\Party;
use App\Models\Payment;
use App\Salon\Models\SalonPackage;
use App\Salon\Services\AppointmentService;
use App\Tenancy\TenantContext;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class PackageController extends Controller
{
    public function index(): View
    {
        return view('salon.packages.index', [
            'packages' => SalonPackage::with('party')->orderByDesc('id')->paginate(50),
            'parties' => Party::orderBy('name')->get(['id', 'name', 'phone']),
        ]);
    }

    public function store(Request $request, AppointmentService $service): RedirectResponse
    {
        $data = $request->validate([
            'party_id' => ['required', 'integer', Rule::exists('parties', 'id')->where('tenant_id', app(TenantContext::class)->id())],
            'name' => ['required', 'string', 'max:150'],
            'total_sessions' => ['required', 'integer', 'min:1', 'max:999'],
            'price' => ['required', 'numeric', 'min:0'],
            'collect' => ['nullable', 'numeric', 'min:0'],
            'method' => ['nullable', Rule::in(Payment::METHODS)],
        ]);

        $service->sellPackage(
            (int) $data['party_id'], $data['name'], (int) $data['total_sessions'],
            $data['price'], $data['collect'] ?? 0, $data['method'] ?? 'cash',
        );

        return back()->with('status', __('messages.saved'));
    }
}
