<?php

namespace App\Salon\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Models\Party;
use App\Salon\Models\Appointment;
use App\Salon\Models\CustomerNote;
use App\Salon\Services\LoyaltyService;
use App\Salon\Support\AppointmentStatus;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class CustomerController extends Controller
{
    public function __construct(private readonly LoyaltyService $loyalty)
    {
    }

    public function index(): View
    {
        $cutoff = today()->subDays(60)->toDateString();
        $lastVisit = Appointment::where('status', AppointmentStatus::DONE)
            ->selectRaw('party_id, max(starts_at) as last_at')->groupBy('party_id')
            ->pluck('last_at', 'party_id');

        $notVisited = Party::orderBy('name')->get()->filter(function (Party $p) use ($lastVisit, $cutoff) {
            $last = $lastVisit[$p->id] ?? null;

            return $last !== null && substr((string) $last, 0, 10) < $cutoff;
        });

        $birthdays = Party::whereNotNull('birth_date')->get()->filter(
            fn (Party $p) => \App\Support\Birthday::isWithin($p->birth_date, today(), 7)
        );

        return view('salon.customers.index', [
            'parties' => Party::withBalance()->orderBy('name')->get(),
            'notVisited' => $notVisited,
            'birthdays' => $birthdays,
        ]);
    }

    public function show(Party $party): View
    {
        $party->load(['customerNotes.author']);
        $appointments = Appointment::with(['staff', 'lines.service'])
            ->where('party_id', $party->id)->orderByDesc('starts_at')->limit(20)->get();
        $packages = \App\Salon\Models\SalonPackage::where('party_id', $party->id)->orderByDesc('id')->get();

        $balance = (int) Party::withBalance()->whereKey($party->id)->value('balance_paise');

        return view('salon.customers.show', [
            'party' => $party,
            'balance' => $balance,
            'appointments' => $appointments,
            'packages' => $packages,
            'loyaltyPoints' => $this->loyalty->availableFor($party),
            'notes' => CustomerNote::where('party_id', $party->id)->with('author')->orderByDesc('id')->get(),
        ]);
    }

    public function note(Request $request, Party $party): RedirectResponse
    {
        $data = $request->validate(['body' => ['required', 'string', 'max:2000']]);

        CustomerNote::create([
            'party_id' => $party->id, 'body' => trim($data['body']), 'author_id' => auth()->id(),
        ]);

        return back()->with('status', __('messages.saved'));
    }
}
