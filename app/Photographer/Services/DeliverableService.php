<?php

namespace App\Photographer\Services;

use App\Photographer\Models\Booking;
use App\Photographer\Models\Deliverable;
use Illuminate\Database\Eloquent\Collection as EloquentCollection;
use InvalidArgumentException;

class DeliverableService
{
    /** @return array<int, string> */
    public function stages(): array
    {
        return Deliverable::STAGES;
    }

    /** Create any missing tracker rows (in stage order) for a booking. */
    public function ensureForBooking(Booking $booking): EloquentCollection
    {
        foreach (Deliverable::STAGES as $stage) {
            Deliverable::firstOrCreate(
                ['booking_id' => $booking->id, 'stage' => $stage],
                [],
            );
        }

        return $this->forBooking($booking);
    }

    /** Tracker rows for one booking, in pipeline order. */
    public function forBooking(Booking $booking): EloquentCollection
    {
        $order = array_flip(Deliverable::STAGES);

        return $booking->deliverables()->get()
            ->sortBy(fn (Deliverable $d) => $order[$d->stage] ?? 99)
            ->values();
    }

    public function setDue(Booking $booking, string $stage, ?string $dueOn, ?string $notes = null): Deliverable
    {
        $deliverable = $this->rowFor($booking, $stage);
        $deliverable->due_on = $dueOn ?: null;
        if ($notes !== null) {
            $deliverable->notes = $notes ?: null;
        }
        $deliverable->save();

        return $deliverable;
    }

    /**
     * Mark one pipeline stage done today (done_on defaults to today; passing
     * stage "delivered" also stamps the final row). Due date/notes may be set
     * in the same call.
     */
    public function advance(Booking $booking, string $stage, ?string $dueOn = null, ?string $notes = null, ?string $doneOn = null): Deliverable
    {
        $deliverable = $this->rowFor($booking, $stage);
        $deliverable->done_on = $doneOn ?? today()->toDateString();
        if ($dueOn !== null) {
            $deliverable->due_on = $dueOn ?: null;
        }
        if ($notes !== null) {
            $deliverable->notes = $notes ?: null;
        }
        $deliverable->save();

        return $deliverable->refresh();
    }

    /**
     * Overdue tracker rows: due date passed, not done, and not the delivered
     * stage (cancelled bookings are excluded).
     *
     * @return EloquentCollection<int, Deliverable>
     */
    public function overdue(?Booking $booking = null): EloquentCollection
    {
        return Deliverable::query()
            ->whereNotNull('due_on')
            ->whereDate('due_on', '<', today())
            ->whereNull('done_on')
            ->where('stage', '<>', 'delivered')
            ->whereHas('booking', fn ($q) => $q
                ->when($booking, fn ($b) => $b->whereKey($booking->id))
                ->where('stage', '<>', 'cancelled'))
            ->orderBy('due_on')
            ->with('booking.party')
            ->get();
    }

    private function rowFor(Booking $booking, string $stage): Deliverable
    {
        if (! in_array($stage, Deliverable::STAGES, true)) {
            throw new InvalidArgumentException("Unknown deliverable stage: {$stage}");
        }

        return Deliverable::firstOrCreate(['booking_id' => $booking->id, 'stage' => $stage]);
    }
}
