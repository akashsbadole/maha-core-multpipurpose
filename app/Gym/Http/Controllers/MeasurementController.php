<?php

namespace App\Gym\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Gym\Models\Membership;
use App\Gym\Models\Measurement;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class MeasurementController extends Controller
{
    public function store(Request $request, Membership $membership): RedirectResponse
    {
        $data = $request->validate([
            'on_date' => ['required', 'date'],
            'weight_kg' => ['nullable', 'numeric', 'min:0'],
            'height_cm' => ['nullable', 'numeric', 'min:0'],
            'notes' => ['nullable', 'string', 'max:500'],
        ]);

        Measurement::create([
            'membership_id' => $membership->id,
            'on_date' => $data['on_date'],
            'weight_kg' => $data['weight_kg'] ?? null,
            'height_cm' => $data['height_cm'] ?? null,
            'notes' => $data['notes'] ?? null,
        ]);

        return back()->with('status', __('messages.saved'));
    }
}
