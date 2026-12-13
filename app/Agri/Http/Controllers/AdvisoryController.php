<?php

namespace App\Agri\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Agri\Models\Advisory;
use App\Agri\Models\FarmerProfile;
use App\Agri\Services\AdvisoryService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class AdvisoryController extends Controller
{
    public function index(): View
    {
        return view('agri.advisories.index', [
            'advisories' => Advisory::orderByDesc('on_date')->orderByDesc('id')->paginate(30),
            'villages' => FarmerProfile::distinct()->orderBy('village')->pluck('village'),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'title' => ['required', 'string', 'max:200'],
            'body' => ['required', 'string', 'max:5000'],
            'on_date' => ['required', 'date'],
            'village' => ['nullable', 'string', 'max:120'],
        ]);
        Advisory::create($data);

        return back()->with('status', __('messages.saved'));
    }

    public function show(Advisory $advisory, AdvisoryService $service): View
    {
        return view('agri.advisories.show', [
            'advisory' => $advisory,
            'recipients' => $service->recipients($advisory),
        ]);
    }

    public function destroy(Advisory $advisory): RedirectResponse
    {
        $advisory->delete();

        return back()->with('status', __('messages.saved'));
    }
}
