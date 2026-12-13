<?php

namespace App\Gym\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Gym\Models\ClassBooking;
use App\Gym\Models\GymClass;
use App\Gym\Models\Membership;
use App\Gym\Services\GymFeatureService;
use App\Tenancy\TenantContext;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use InvalidArgumentException;

class GymClassController extends Controller
{
    public function __construct(private readonly GymFeatureService $service)
    {
    }

    public function index(Request $request): View
    {
        $date = (string) $request->query('date', today()->toDateString());
        $classes = GymClass::withCount(['bookings as booked_count' => fn ($q) => $q->whereDate('on_date', $date)])
            ->orderBy('name')->get();

        return view('gym.classes.index', [
            'classes' => $classes,
            'date' => $date,
            'memberships' => Membership::with('party')
                ->whereDate('start_on', '<=', $date)->whereDate('end_on', '>=', $date)
                ->orderBy('id')->get(),
            'bookings' => ClassBooking::with(['gymClass', 'membership.party'])
                ->whereDate('on_date', $date)->orderBy('class_id')->get(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'schedule_text' => ['nullable', 'string', 'max:200'],
            'capacity' => ['required', 'integer', 'min:1'],
        ]);
        GymClass::create($data);

        return back()->with('status', __('messages.saved'));
    }

    public function book(Request $request, GymClass $class): RedirectResponse
    {
        $data = $request->validate([
            'membership_id' => ['required', 'integer', Rule::exists('gym_memberships', 'id')->where('tenant_id', app(TenantContext::class)->id())],
            'on_date' => ['required', 'date'],
        ]);

        try {
            $this->service->bookClass($class, Membership::findOrFail($data['membership_id']), $data['on_date']);
        } catch (InvalidArgumentException $e) {
            return back()->with('error', $e->getMessage());
        }

        return back()->with('status', __('gym.class_booked'));
    }

    public function destroy(GymClass $class): RedirectResponse
    {
        $class->delete();

        return back()->with('status', __('messages.saved'));
    }
}
