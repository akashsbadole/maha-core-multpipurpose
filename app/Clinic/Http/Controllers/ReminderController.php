<?php

namespace App\Clinic\Http\Controllers;

use App\Clinic\Models\Appointment;
use App\Clinic\Models\Visit;
use App\Http\Controllers\Controller;
use App\Tenancy\TenantContext;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class ReminderController extends Controller
{
    public function index(): View
    {
        $tomorrow = today()->addDay()->toDateString();

        return view('clinic.reminders', [
            'tomorrow' => $tomorrow,
            'appointments' => Appointment::with('patient.party')
                ->whereDate('appointment_date', $tomorrow)->where('status', 'booked')->orderBy('token')->get(),
            'followUps' => Visit::with('patient.party')
                ->whereIn('follow_up_status', ['pending', 'reminded'])
                ->whereDate('follow_up_on', '<=', today()->addDays(3)->toDateString())
                ->orderBy('follow_up_on')->get(),
        ]);
    }

    public function appointment(Appointment $appointment, TenantContext $tenants): RedirectResponse
    {
        $appointment->load('patient.party');
        $phone = $appointment->patient->party->phone;

        if (! $phone) {
            return back()->with('error', __('clinic.no_phone'));
        }

        $message = __('clinic.appointment_text', [
            'name' => $appointment->patient->party->name,
            'clinic' => $tenants->get()->name,
            'date' => $appointment->appointment_date->format('d/m/Y'),
            'token' => $appointment->token,
        ], 'mr');

        $appointment->update(['reminded_at' => now()]);

        return redirect()->away('https://wa.me/' . $phone . '?text=' . rawurlencode($message));
    }

    public function followUp(Visit $visit, TenantContext $tenants): RedirectResponse
    {
        $visit->load('patient.party');
        $phone = $visit->patient->party->phone;

        if (! $phone || $visit->follow_up_on === null) {
            return back()->with('error', __('clinic.no_phone'));
        }

        $message = __('clinic.followup_text', [
            'name' => $visit->patient->party->name,
            'clinic' => $tenants->get()->name,
            'date' => $visit->follow_up_on->format('d/m/Y'),
        ], 'mr');

        $visit->update(['follow_up_status' => 'reminded']);

        return redirect()->away('https://wa.me/' . $phone . '?text=' . rawurlencode($message));
    }

    public function followUpDone(Visit $visit): RedirectResponse
    {
        $visit->update(['follow_up_status' => 'done']);

        return back();
    }
}
