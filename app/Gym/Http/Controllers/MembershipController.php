<?php

namespace App\Gym\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Models\Party;
use App\Models\Payment;
use App\Support\Phone;
use App\Support\WhatsAppLink;
use App\Gym\Models\Membership;
use App\Gym\Models\Plan;
use App\Gym\Services\MembershipService;
use App\Gym\Support\MembershipDates;
use App\Tenancy\TenantContext;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use InvalidArgumentException;

class MembershipController extends Controller
{
    public function __construct(private readonly MembershipService $service)
    {
    }

    public function index(): View
    {
        return view('gym.memberships.index', [
            'memberships' => Membership::with(['party', 'plan', 'invoice'])->orderByDesc('end_on')->paginate(50),
        ]);
    }

    public function create(): View
    {
        return view('gym.memberships.form', [
            'parties' => Party::orderBy('name')->get(['id', 'name', 'phone']),
            'plans' => Plan::active()->orderBy('duration_months')->get(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'party_id' => ['nullable', 'integer', Rule::exists('parties', 'id')->where('tenant_id', app(TenantContext::class)->id())],
            'member_name' => ['nullable', 'string', 'max:120'],
            'member_phone' => ['nullable', 'string', 'max:20'],
            'plan_id' => ['required', 'integer', Rule::exists('gym_plans', 'id')->where('tenant_id', app(TenantContext::class)->id())],
            'start_on' => ['required', 'date'],
            'collect' => ['nullable', 'numeric', 'min:0'],
            'method' => ['nullable', Rule::in(Payment::METHODS)],
            'referred_by_party_id' => ['nullable', 'integer', Rule::exists('parties', 'id')->where('tenant_id', app(TenantContext::class)->id())],
            'trainer_name' => ['nullable', 'string', 'max:120'],
        ]);

        $party = app(\App\Services\PartyResolver::class)->resolve(
            $data['party_id'] ?? null,
            $data['member_name'] ?? null,
            $data['member_phone'] ?? null,
        );
        if (! $party) {
            throw ValidationException::withMessages(['party_id' => __('gym.member_required')]);
        }

        $plan = Plan::findOrFail($data['plan_id']);
        $membership = $this->service->join(
            $party, $plan, $data['start_on'], $data['collect'] ?? 0, $data['method'] ?? 'cash',
            ! empty($data['referred_by_party_id']) ? Party::findOrFail($data['referred_by_party_id']) : null,
            $data['trainer_name'] ?? null,
        );

        return redirect()->route('gym.memberships.show', $membership)->with('status', __('messages.saved'));
    }

    public function show(Membership $membership): View
    {
        $membership->load(['party', 'plan', 'invoice', 'freezes', 'measurements', 'referredBy']);

        $balance = (int) Party::withBalance()->whereKey($membership->party->id)->value('balance_paise');

        return view('gym.memberships.show', [
            'membership' => $membership,
            'balance' => $balance,
        ]);
    }

    public function renew(Request $request, Membership $membership): RedirectResponse
    {
        $data = $request->validate([
            'collect' => ['nullable', 'numeric', 'min:0'],
            'method' => ['nullable', Rule::in(Payment::METHODS)],
        ]);

        $this->service->renew($membership, $data['collect'] ?? 0, $data['method'] ?? 'cash');

        return back()->with('status', __('gym.renewed'));
    }

    public function freeze(Request $request, Membership $membership): RedirectResponse
    {
        $data = $request->validate([
            'from_on' => ['required', 'date'],
            'days' => ['required', 'integer', 'min:1', 'max:365'],
        ]);

        try {
            $this->service->freeze($membership, $data['from_on'], (int) $data['days']);
        } catch (InvalidArgumentException $e) {
            return back()->with('error', $e->getMessage());
        }

        return back()->with('status', __('gym.frozen'));
    }

    public function lists(): View
    {
        $expiring = Membership::expiringSoon()->with('party')->orderBy('end_on')->get();
        $expired = Membership::expired()->with('party')->orderByDesc('end_on')->get();

        $cutoff = today()->subDays(14)->toDateString();
        $inactive = Membership::with('party')
            ->withMax('checkins as last_checkin_on', 'checked_in_on')
            ->whereDate('end_on', '>=', today())
            ->get()
            ->filter(function (Membership $m) use ($cutoff) {
                $last = $m->last_checkin_on ? substr((string) $m->last_checkin_on, 0, 10) : null;
                $reference = $last ?? $m->start_on->toDateString();

                return $reference < $cutoff;
            });

        $birthdays = Party::whereNotNull('birth_date')->get()
            ->filter(fn (Party $p) => MembershipDates::isBirthdayWithin($p->birth_date, today(), 7))
            ->map(fn (Party $p) => [
                'party' => $p,
                'next' => MembershipDates::nextBirthday($p->birth_date, today()),
            ])->sortBy('next');

        $wa = function (Membership $m, string $key) {
            $party = $m->party;

            return $party ? WhatsAppLink::to($party->phone, __('gym.' . $key, [
                'name' => $party->name,
                'date' => $m->end_on->format('d/m/Y'),
            ], 'mr')) : null;
        };

        return view('gym.memberships.lists', [
            'expiring' => $expiring,
            'expired' => $expired,
            'inactive' => $inactive,
            'birthdays' => $birthdays,
            'wa' => $wa,
        ]);
    }

    public function checkinPage(): View
    {
        return view('gym.checkin', [
            'todayCount' => \App\Gym\Models\Checkin::whereDate('checked_in_on', today())->count(),
            'result' => session('checkin_result'),
        ]);
    }

    public function checkin(Request $request): RedirectResponse
    {
        $data = $request->validate(['phone' => ['required', 'string', 'max:20']]);

        try {
            $result = $this->service->checkInByPhone($data['phone']);
        } catch (InvalidArgumentException $e) {
            return back()->with('error', __('gym.member_not_found'))->withInput();
        }

        return back()->with('checkin_result', [
            'name' => $result['party']->name,
            'created' => $result['created'],
            'count' => \App\Gym\Models\Checkin::whereDate('checked_in_on', today())->count(),
        ]);
    }
}
