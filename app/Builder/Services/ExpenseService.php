<?php

namespace App\Builder\Services;

use App\Models\Party;
use App\Services\PayableService;
use App\Support\Money;
use App\Builder\Models\Expense;
use App\Builder\Models\Project;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

class ExpenseService
{
    public function __construct(private readonly PayableService $payables)
    {
    }

    public function record(
        Project $project,
        string $head,
        ?Party $vendor,
        string $label,
        string|int|float $rupees,
        string $spentOn,
        string|int|float $paidNowRupees = 0,
        string $method = 'cash',
        ?UploadedFile $billPhoto = null,
    ): Expense {
        $amount = Money::toPaise($rupees);
        if ($amount <= 0) {
            throw new InvalidArgumentException(__('builder.amount_positive'));
        }
        if (! in_array($head, Project::HEADS, true)) {
            throw new InvalidArgumentException(__('builder.head_invalid'));
        }

        return DB::transaction(function () use ($project, $head, $vendor, $label, $amount, $spentOn, $paidNowRupees, $method, $billPhoto) {
            $path = null;
            if ($billPhoto) {
                $path = $billPhoto->store('builder/bills', 'local');
            }

            $expense = Expense::create([
                'project_id' => $project->id,
                'head' => $head,
                'vendor_party_id' => $vendor?->id,
                'label' => trim($label),
                'amount_paise' => $amount,
                'spent_on' => $spentOn,
                'bill_photo_path' => $path,
            ]);

            if ($vendor) {
                $payable = $this->payables->recordPayable($vendor, $amount, $spentOn, $expense);
                $expense->update(['payable_id' => $payable->id]);

                $paidNow = Money::toPaise($paidNowRupees);
                if ($paidNow > 0) {
                    $this->payables->recordOutboundPayment($vendor, min($paidNow, $amount), [
                        'method' => $method, 'paid_on' => $spentOn,
                    ], $payable->id);
                }
            }

            return $expense->refresh();
        });
    }
}
