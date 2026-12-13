<?php

namespace App\Photographer\Services;

use App\Photographer\Models\Assignment;
use App\Photographer\Models\Booking;
use App\Photographer\Models\Crew;
use App\Photographer\Support\Clash;
use Illuminate\Database\Eloquent\Collection as EloquentCollection;

class AssignmentService
{
    /**
     * Assign crew to a booking. The assignment is always created; any other
     * booking for the same crew member on the same date whose times overlap
     * (see Clash) is returned as a warning for the caller to flash.
     *
     * @return array{assignment: Assignment, clashes: EloquentCollection<int, Booking>}
     */
    public function assign(Booking $booking, Crew $crew, string $role, int $payoutPaise = 0): array
    {
        $clashes = $this->clashesFor($booking, $crew);

        $assignment = Assignment::create([
            'booking_id' => $booking->id,
            'crew_id' => $crew->id,
            'role' => $role,
            'payout_paise' => max(0, $payoutPaise),
        ]);

        return ['assignment' => $assignment, 'clashes' => $clashes];
    }

    /** @return EloquentCollection<int, Booking> */
    public function clashesFor(Booking $booking, Crew $crew): EloquentCollection
    {
        $others = Booking::whereKeyNot($booking->id)
            ->whereDate('event_on', $booking->event_on->toDateString())
            ->where('stage', '<>', 'cancelled')
            ->whereHas('assignments', fn ($q) => $q->where('crew_id', $crew->id))
            ->get();

        return $others->filter(fn (Booking $other) => Clash::bookingsOverlap($booking, $other))->values();
    }
}
