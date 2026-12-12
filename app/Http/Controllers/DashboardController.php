<?php

namespace App\Http\Controllers;

use App\Models\Invoice;
use App\Models\Party;
use App\Models\Payment;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function __invoke(): View
    {
        $opening = (int) Party::sum('opening_balance_paise');
        $billed = (int) Invoice::where('status', '<>', Invoice::STATUS_VOID)->sum('total_paise');
        $received = (int) Payment::sum('amount_paise');

        $overdue = (int) Invoice::overdue()->sum(DB::raw('total_paise - paid_paise'));
        $today = (int) Payment::whereDate('paid_on', today())->sum('amount_paise');

        $debtors = Party::withBalance()->orderByDesc('balance_paise')->limit(5)->get()
            ->filter(fn ($p) => (int) $p->balance_paise > 0);

        $recent = Invoice::with('party')->where('status', '<>', Invoice::STATUS_VOID)->latest('id')->limit(5)->get();

        return view('dashboard', [
            'receivable' => $opening + $billed - $received,
            'overdue' => $overdue,
            'today' => $today,
            'debtors' => $debtors,
            'recent' => $recent,
        ]);
    }
}
