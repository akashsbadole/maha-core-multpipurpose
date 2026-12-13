<?php

namespace App\Dairy\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Models\Payment;
use App\Dairy\Models\Cycle;
use App\Dairy\Models\Deduction;
use App\Dairy\Models\Farmer;
use App\Dairy\Services\CycleService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use InvalidArgumentException;

class CycleController extends Controller
{
    public function __construct(private readonly CycleService $cycles)
    {
    }

    public function index(): View
    {
        return view('dairy.cycles.index', [
            'cycles' => Cycle::with(['farmer', 'payable', 'deductions'])->orderByDesc('to_on')->orderByDesc('id')->paginate(50),
            'farmers' => Farmer::with('party')->orderBy('code')->get(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'farmer_party_id' => ['required', 'integer'],
            'from_on' => ['required', 'date'],
            'to_on' => ['required', 'date', 'after_or_equal:from_on'],
            'bonus_pct' => ['nullable', 'numeric', 'min:0', 'max:100'],
            'deductions' => ['nullable', 'array'],
            'deductions.*.kind' => ['nullable', Rule::in(Deduction::KINDS)],
            'deductions.*.label' => ['nullable', 'string', 'max:150'],
            'deductions.*.amount' => ['nullable', 'numeric', 'min:0'],
        ]);

        $farmer = Farmer::with('party')->where('party_id', $data['farmer_party_id'])->first();
        if (! $farmer) {
            return back()->withInput()->with('error', __('dairy.farmer_not_found'));
        }

        try {
            $this->cycles->closeCycle($farmer->party, $data['from_on'], $data['to_on'], $data['deductions'] ?? [], $data['bonus_pct'] ?? 0);
        } catch (InvalidArgumentException $e) {
            return back()->withInput()->with('error', $e->getMessage());
        }

        return back()->with('status', __('messages.saved'));
    }

    public function pay(Request $request, Cycle $cycle): RedirectResponse
    {
        $data = $request->validate([
            'amount' => ['required', 'numeric', 'min:0.01'],
            'method' => ['required', Rule::in(Payment::METHODS)],
            'paid_on' => ['required', 'date'],
        ]);

        try {
            $this->cycles->payCycle($cycle, $data['amount'], $data['method'], $data['paid_on']);
        } catch (InvalidArgumentException $e) {
            return back()->with('error', $e->getMessage());
        }

        return back()->with('status', __('messages.saved'));
    }

    public function advance(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'farmer_party_id' => ['required', 'integer'],
            'amount' => ['required', 'numeric', 'min:0.01'],
            'method' => ['required', Rule::in(Payment::METHODS)],
            'paid_on' => ['required', 'date'],
        ]);

        $farmer = Farmer::with('party')->where('party_id', $data['farmer_party_id'])->first();
        if (! $farmer) {
            return back()->with('error', __('dairy.farmer_not_found'));
        }

        $this->cycles->advanceToFarmer($farmer->party, $data['amount'], $data['method'], $data['paid_on']);

        return back()->with('status', __('messages.saved'));
    }
}
