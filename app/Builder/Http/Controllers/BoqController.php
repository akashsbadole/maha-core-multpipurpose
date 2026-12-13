<?php

namespace App\Builder\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Support\Money;
use App\Builder\Models\BoqItem;
use App\Builder\Models\Project;
use App\Builder\Services\BoqService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class BoqController extends Controller
{
    public function store(Request $request, Project $project): RedirectResponse
    {
        $data = $request->validate([
            'description' => ['required', 'string', 'max:255'],
            'unit' => ['nullable', 'string', 'max:30'],
            'qty' => ['required', 'numeric', 'min:0'],
            'rate' => ['required', 'numeric', 'min:0'],
            'head' => ['required', Rule::in(Project::HEADS)],
        ]);

        BoqItem::create([
            'project_id' => $project->id,
            'description' => trim($data['description']),
            'unit' => $data['unit'] ?? null,
            'qty' => $data['qty'],
            'rate_paise' => Money::toPaise($data['rate']),
            'head' => $data['head'],
        ]);

        return back()->with('status', __('messages.saved'));
    }

    public function destroy(Project $project, BoqItem $item): RedirectResponse
    {
        abort_unless($item->project_id === $project->id, 404);
        $item->delete();

        return back()->with('status', __('messages.saved'));
    }

    public function applyBudgets(Project $project, BoqService $service): RedirectResponse
    {
        $service->applyToBudgets($project);

        return back()->with('status', __('builder.boq_applied'));
    }
}
