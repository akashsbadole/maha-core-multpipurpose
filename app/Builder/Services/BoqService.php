<?php

namespace App\Builder\Services;

use App\Builder\Models\Budget;
use App\Builder\Models\Project;

class BoqService
{
    /** @return array<string,int> head => total paise */
    public function totalsByHead(Project $project): array
    {
        $out = [];
        foreach ($project->boqItems()->get() as $item) {
            $out[$item->head] = ($out[$item->head] ?? 0) + $item->amountPaise();
        }

        return $out;
    }

    public function grandTotalPaise(Project $project): int
    {
        return (int) array_sum($this->totalsByHead($project));
    }

    /** Seed/update per-head budgets from BOQ totals. */
    public function applyToBudgets(Project $project): void
    {
        foreach ($this->totalsByHead($project) as $head => $total) {
            Budget::updateOrCreate(
                ['project_id' => $project->id, 'head' => $head],
                ['budget_paise' => $total],
            );
        }
    }
}
