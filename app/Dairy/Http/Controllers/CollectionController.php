<?php

namespace App\Dairy\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Dairy\Models\Farmer;
use App\Dairy\Services\CollectionService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use InvalidArgumentException;

class CollectionController extends Controller
{
    public function __construct(private readonly CollectionService $collections)
    {
    }

    public function index(Request $request): View
    {
        $date = (string) $request->query('date', today()->toDateString());

        return view('dairy.collections.index', [
            'date' => $date,
            'sheet' => $this->collections->dailySheet($date),
            'farmers' => Farmer::with('party')->orderBy('code')->get(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'farmer_party_id' => ['required', 'integer'],
            'on_date' => ['required', 'date'],
            'session' => ['required', 'in:morning,evening'],
            'litres' => ['required', 'numeric', 'min:0.001'],
            'fat_pct' => ['required', 'numeric', 'min:0'],
            'snf_pct' => ['required', 'numeric', 'min:0'],
        ]);

        $farmer = Farmer::with('party')->where('party_id', $data['farmer_party_id'])->first();
        if (! $farmer) {
            return back()->withInput()->with('error', __('dairy.farmer_not_found'));
        }

        try {
            $this->collections->record($farmer->party, $data['on_date'], $data['session'], $data['litres'], $data['fat_pct'], $data['snf_pct']);
        } catch (InvalidArgumentException $e) {
            return back()->withInput()->with('error', $e->getMessage());
        }

        return back()->with('status', __('messages.saved'));
    }
}
