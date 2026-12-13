<?php

namespace App\Events\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Events\Models\AuspiciousDate;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class AuspiciousDateController extends Controller
{
    public function index(): View
    {
        return view('events.auspicious.index', [
            'dates' => AuspiciousDate::orderBy('on_date')->paginate(50),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'on_date' => ['required', 'date', 'unique:events_auspicious_dates,on_date'],
            'label' => ['nullable', 'string', 'max:120'],
        ]);

        AuspiciousDate::create($data);

        return back()->with('status', __('messages.saved'));
    }

    public function destroy(AuspiciousDate $auspiciousDate): RedirectResponse
    {
        $auspiciousDate->delete();

        return back()->with('status', __('messages.saved'));
    }
}
