<?php

namespace App\Agri\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Agri\Models\Season;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class SeasonController extends Controller
{
    public function index(): View
    {
        return view('agri.seasons.index', ['seasons' => Season::orderByDesc('id')->paginate(50)]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:60'],
            'year_label' => ['nullable', 'string', 'max:30'],
            'starts_on' => ['nullable', 'date'],
            'ends_on' => ['nullable', 'date', 'after_or_equal:starts_on'],
        ]);

        Season::create($data);

        return back()->with('status', __('messages.saved'));
    }

    public function destroy(Season $season): RedirectResponse
    {
        if ($season->creditSales()->exists()) {
            return back()->with('error', __('agri.season_delete_blocked'));
        }
        $season->delete();

        return back()->with('status', __('messages.saved'));
    }
}
