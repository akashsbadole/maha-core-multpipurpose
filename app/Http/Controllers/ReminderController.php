<?php

namespace App\Http\Controllers;

use App\Models\Invoice;
use App\Models\Party;
use App\Models\Reminder;
use App\Services\LedgerService;
use App\Services\ReminderService;
use App\Tenancy\TenantContext;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class ReminderController extends Controller
{
    public function index(): View
    {
        $overdue = Invoice::overdue()
            ->select('party_id', DB::raw('sum(total_paise - paid_paise) as due_paise'), DB::raw('min(due_date) as oldest_due'))
            ->groupBy('party_id')
            ->with('party')
            ->orderByDesc('due_paise')
            ->get();

        $log = Reminder::with('party')->latest('id')->paginate(20)->withQueryString();

        return view('reminders.index', ['overdue' => $overdue, 'log' => $log, 'logLinks' => $log]);
    }

    public function store(Party $party, LedgerService $ledger, ReminderService $reminders, TenantContext $tenants): RedirectResponse
    {
        $balance = $ledger->balance($party);

        if (! $party->phone || $balance <= 0) {
            return back()->with('error', __('messages.no_phone_or_due'));
        }

        $message = $reminders->message($tenants->get(), $party, $balance);

        Reminder::create([
            'party_id' => $party->id,
            'channel' => 'whatsapp_link',
            'message' => $message,
            'status' => Reminder::STATUS_OPENED,
        ]);

        return redirect()->away($reminders->whatsappLink($party, $message));
    }
}
