<?php

namespace App\Photographer\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Photographer\Models\Booking;
use App\Photographer\Models\Gear;
use App\Tenancy\TenantContext;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class GearController extends Controller
{
    public function index(): View
    {
        return view('photographer.gear.index', [
            'gear' => Gear::with('assignedBooking')->orderBy('name')->paginate(50),
            'bookings' => Booking::orderByDesc('event_on')->limit(50)->get(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        Gear::create($this->validated($request));

        return back()->with('status', __('messages.saved'));
    }

    public function update(Request $request, Gear $gear): RedirectResponse
    {
        $gear->update($this->validated($request));

        return back()->with('status', __('messages.saved'));
    }

    public function destroy(Gear $gear): RedirectResponse
    {
        $gear->delete();

        return back()->with('status', __('messages.saved'));
    }

    private function validated(Request $request): array
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:150'],
            'status' => ['required', Rule::in(Gear::STATUSES)],
            'assigned_booking_id' => ['nullable', 'integer', Rule::exists('photo_bookings', 'id')->where('tenant_id', app(TenantContext::class)->id())],
            'note' => ['nullable', 'string', 'max:255'],
        ]);

        return [
            'name' => trim($data['name']),
            'status' => $data['status'],
            'assigned_booking_id' => $data['assigned_booking_id'] ?? null,
            'note' => $data['note'] ?? null,
        ];
    }
}
