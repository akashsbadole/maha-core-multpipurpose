<?php

namespace App\Builder\Services;

use App\Builder\Models\Project;
use App\Builder\Models\StockEntry;
use App\Builder\Support\BudgetReport;

class ProjectReportService
{
    public function summary(Project $project): array
    {
        $budgets = $project->budgets()->pluck('budget_paise', 'head')->all();
        $actuals = $project->expenses()->selectRaw('head, sum(amount_paise) as total')
            ->groupBy('head')->pluck('total', 'head')->all();
        // Labour wages accrued through attendance also count as labour actuals.
        $labourWages = (int) $project->attendance()->get()->sum(fn ($a) => $a->amountPaise());
        if ($labourWages > 0) {
            $actuals['labour'] = (int) ($actuals['labour'] ?? 0) + $labourWages;
        }

        $totalExpenses = (int) array_sum($actuals);

        return [
            'rows' => BudgetReport::rows($budgets, $actuals, Project::HEADS),
            'total_expenses_paise' => $totalExpenses,
            'margin_paise' => (int) $project->contract_paise - $totalExpenses,
            'stock' => $this->stockBalances($project),
        ];
    }

    /** @return array<string,float> item => balance qty */
    public function stockBalances(Project $project): array
    {
        $entries = StockEntry::where('project_id', $project->id)->get();
        $out = [];
        foreach ($entries as $entry) {
            $out[$entry->item_name] = round(($out[$entry->item_name] ?? 0) + $entry->signedQty(), 3);
        }

        return $out;
    }
}
