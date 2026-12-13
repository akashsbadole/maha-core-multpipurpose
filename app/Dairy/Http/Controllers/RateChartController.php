<?php

namespace App\Dairy\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Dairy\Models\RateChart;
use App\Dairy\Services\RateChartService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use InvalidArgumentException;

class RateChartController extends Controller
{
    public function index(): View
    {
        return view('dairy.rates.index', [
            'charts' => RateChart::with('lines')->orderByDesc('effective_from')->orderByDesc('id')->paginate(20),
        ]);
    }

    public function store(Request $request, RateChartService $service): RedirectResponse
    {
        $data = $request->validate([
            'effective_from' => ['required', 'date'],
            'label' => ['nullable', 'string', 'max:120'],
            'lines' => ['required', 'array', 'min:1'],
            'lines.*.fat_min' => ['nullable', 'numeric', 'min:0'],
            'lines.*.fat_max' => ['nullable', 'numeric', 'min:0'],
            'lines.*.snf_min' => ['nullable', 'numeric', 'min:0'],
            'lines.*.snf_max' => ['nullable', 'numeric', 'min:0'],
            'lines.*.rate' => ['nullable', 'numeric', 'min:0'],
        ]);

        try {
            $service->create($data['effective_from'], $data['lines'], $data['label'] ?? null);
        } catch (InvalidArgumentException $e) {
            return back()->withInput()->with('error', $e->getMessage());
        }

        return back()->with('status', __('messages.saved'));
    }

    public function destroy(RateChart $chart): RedirectResponse
    {
        $chart->lines()->delete();
        $chart->delete();

        return back()->with('status', __('messages.saved'));
    }
}
