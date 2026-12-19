<?php

namespace App\Photographer\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Models\Invoice;
use App\Models\Party;
use App\Models\Payment;
use App\Photographer\Models\Booking;
use App\Photographer\Models\Crew;
use App\Photographer\Models\Deliverable;
use App\Photographer\Models\Package;
use App\Photographer\Models\Quote;
use App\Photographer\Services\AssignmentService;
use App\Photographer\Services\BookingService;
use App\Photographer\Services\DeliverableService;
use App\Photographer\Services\ProfitService;
use App\Photographer\Services\QuoteService;
use App\Support\InvoiceCalculator;
use App\Support\Money;
use App\Tenancy\TenantContext;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use InvalidArgumentException;

class BookingController extends Controller
{
    public function __construct(
        private readonly BookingService $bookings,
        private readonly QuoteService $quotes,
        private readonly AssignmentService $assignments,
        private readonly DeliverableService $deliverables,
        private readonly ProfitService $profit,
    ) {
    }

    public function index(): View
    {
        return view('photographer.bookings.index', [
            'bookings' => Booking::with(['party', 'package'])->orderBy('event_on')->orderBy('id')->paginate(50),
        ]);
    }

    public function create(): View
    {
        return view('photographer.bookings.form', [
            'booking' => null,
            'parties' => $this->parties(),
            'packages' => $this->packages(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $this->validated($request);
        $party = Party::findOrFail($data['party_id']);
        $booking = $this->bookings->create($party, $data);

        return redirect()->route('photographer.bookings.show', $booking)->with('status', __('messages.saved'));
    }

    public function show(Booking $booking): View
    {
        $booking->load(['party', 'package', 'invoice', 'quotes.lines', 'assignments.crew', 'expenses']);

        $balance = $booking->party ? (int) Party::withBalance()->whereKey($booking->party->id)->value('balance_paise') : 0;

        return view('photographer.bookings.show', [
            'booking' => $booking,
            'balance' => $balance,
            'parties' => $this->parties(),
            'packages' => $this->packages(),
            'crew' => Crew::orderBy('name')->get(),
            'deliverables' => $this->deliverables->ensureForBooking($booking),
            'overdueIds' => $this->deliverables->overdue($booking)->pluck('stage')->all(),
            'profit' => $this->profit->forBooking($booking),
            'hasAdvance' => $this->bookings->hasAdvance($booking),
            'reviewLink' => $booking->party ? \App\Support\WhatsAppLink::to($booking->party->phone, __('photographer.review_msg', ['name' => $booking->party->name], 'mr')) : null,
            'gear' => \App\Photographer\Models\Gear::with('assignedBooking')->orderBy('name')->get(),
        ]);
    }

    public function edit(Booking $booking): View
    {
        return view('photographer.bookings.form', [
            'booking' => $booking,
            'parties' => $this->parties(),
            'packages' => $this->packages(),
        ]);
    }

    public function update(Request $request, Booking $booking): RedirectResponse
    {
        $this->bookings->update($booking, $this->validated($request, $booking));

        return redirect()->route('photographer.bookings.show', $booking)->with('status', __('messages.saved'));
    }

    public function destroy(Booking $booking): RedirectResponse
    {
        $booking->delete();

        return redirect()->route('photographer.bookings.index')->with('status', __('messages.saved'));
    }

    public function balances(): View
    {
        $bookings = Booking::with(['party', 'invoice'])
            ->whereNotNull('invoice_id')
            ->whereHas('invoice', fn ($q) => $q
                ->whereIn('status', [Invoice::STATUS_UNPAID, Invoice::STATUS_PARTIAL])
                ->whereColumn('paid_paise', '<', 'total_paise'))
            ->orderBy('event_on')
            ->get();

        return view('photographer.balances.index', ['bookings' => $bookings]);
    }

    public function recordAdvance(Request $request, Booking $booking): RedirectResponse
    {
        $data = $request->validate([
            'amount' => ['required', 'numeric', 'min:0.01'],
            'method' => ['required', Rule::in(Payment::METHODS)],
            'paid_on' => ['required', 'date'],
        ]);

        try {
            $this->bookings->recordAdvance($booking, $data['amount'], $data['method'], $data['paid_on']);
        } catch (InvalidArgumentException $e) {
            return back()->with('error', $e->getMessage());
        }

        return back()->with('status', __('photographer.advance_recorded'));
    }

    public function confirm(Booking $booking): RedirectResponse
    {
        try {
            $this->bookings->confirm($booking);
        } catch (InvalidArgumentException $e) {
            return back()->with('error', $e->getMessage());
        }

        return back()->with('status', __('photographer.booking_confirmed'));
    }

    public function deliver(Booking $booking): RedirectResponse
    {
        $this->bookings->deliver($booking);

        return back()->with('status', __('photographer.booking_delivered'));
    }

    public function cancel(Booking $booking): RedirectResponse
    {
        $this->bookings->cancel($booking);

        return back()->with('status', __('photographer.booking_cancelled'));
    }

    public function updateGallery(Request $request, Booking $booking): RedirectResponse
    {
        $data = $request->validate([
            'gallery_url' => ['nullable', 'url', 'max:500'],
            'approval_status' => ['nullable', 'string', 'max:100'],
            'revision_notes' => ['nullable', 'string', 'max:5000'],
        ]);

        $booking->update($data);

        return back()->with('status', __('messages.saved'));
    }

    public function storeQuote(Request $request, Booking $booking): RedirectResponse
    {
        $data = $request->validate([
            'lines' => ['required', 'array', 'min:1'],
            'lines.*.description' => ['required', 'string', 'max:255'],
            'lines.*.qty' => ['required', 'numeric', 'min:0.001'],
            'lines.*.rate' => ['required', 'numeric', 'min:0'],
            'lines.*.gst_rate' => ['required', Rule::in(InvoiceCalculator::ALLOWED_GST)],
        ]);

        $lines = array_values(array_filter($data['lines'], fn ($l) => trim((string) ($l['description'] ?? '')) !== ''));

        try {
            $this->quotes->createDraft($booking, $lines);
        } catch (InvalidArgumentException $e) {
            throw ValidationException::withMessages(['lines' => $e->getMessage()]);
        }

        return back()->with('status', __('photographer.quote_created'));
    }

    public function sendQuote(Booking $booking, Quote $quote): RedirectResponse
    {
        $this->ownQuote($booking, $quote);

        try {
            $this->quotes->send($quote);
        } catch (InvalidArgumentException $e) {
            return back()->with('error', $e->getMessage());
        }

        return back()->with('status', __('photographer.quote_sent'));
    }

    public function acceptQuote(Booking $booking, Quote $quote): RedirectResponse
    {
        $this->ownQuote($booking, $quote);

        try {
            $this->quotes->accept($quote);
        } catch (InvalidArgumentException $e) {
            return back()->with('error', $e->getMessage());
        }

        return back()->with('status', __('photographer.quote_accepted'));
    }

    public function storeAssignment(Request $request, Booking $booking): RedirectResponse
    {
        $tenantId = app(TenantContext::class)->id();
        $data = $request->validate([
            'crew_id' => ['required', 'integer', Rule::exists('photo_crew', 'id')->where('tenant_id', $tenantId)],
            'role' => ['required', 'string', 'max:80'],
            'payout' => ['nullable', 'numeric', 'min:0'],
        ]);

        $crew = Crew::findOrFail($data['crew_id']);
        $result = $this->assignments->assign($booking, $crew, $data['role'], Money::toPaise($data['payout'] ?? 0));

        $response = back()->with('status', __('photographer.assignment_saved'));

        if ($result['clashes']->isNotEmpty()) {
            $names = $result['clashes']->map(fn ($b) => trim(($b->event_kind . ' · ' . $b->event_on->format('d/m/Y'))))->implode(', ');
            $response->with('warning', __('photographer.clash_warning', ['crew' => $crew->name, 'bookings' => $names]));
        }

        return $response;
    }

    public function updateDeliverable(Request $request, Booking $booking, Deliverable $deliverable): RedirectResponse
    {
        abort_unless($deliverable->booking_id === $booking->id, 404);

        $data = $request->validate([
            'due_on' => ['nullable', 'date'],
            'notes' => ['nullable', 'string', 'max:500'],
        ]);

        $this->deliverables->setDue($booking, $deliverable->stage, $data['due_on'] ?? null, $data['notes'] ?? null);

        return back()->with('status', __('messages.saved'));
    }

    public function advanceDeliverable(Request $request, Booking $booking, Deliverable $deliverable): RedirectResponse
    {
        abort_unless($deliverable->booking_id === $booking->id, 404);

        $data = $request->validate([
            'done_on' => ['nullable', 'date'],
        ]);

        $this->deliverables->advance($booking, $deliverable->stage, null, null, $data['done_on'] ?? null);

        return back()->with('status', __('photographer.deliverable_done'));
    }

    public function storeExpense(Request $request, Booking $booking): RedirectResponse
    {
        $tenantId = app(TenantContext::class)->id();
        $data = $request->validate([
            'label' => ['required', 'string', 'max:255'],
            'amount' => ['required', 'numeric', 'min:0.01'],
            'party_id' => ['nullable', 'integer', Rule::exists('parties', 'id')->where('tenant_id', $tenantId)],
            'spent_on' => ['required', 'date'],
            'method' => ['nullable', Rule::in(Payment::METHODS)],
        ]);

        $vendor = ! empty($data['party_id']) ? Party::findOrFail($data['party_id']) : null;

        try {
            $this->profit->expense(
                $booking,
                $data['label'],
                Money::toPaise($data['amount']),
                $vendor,
                $data['spent_on'],
                $data['method'] ?? 'cash',
            );
        } catch (InvalidArgumentException $e) {
            return back()->with('error', $e->getMessage());
        }

        return back()->with('status', __('photographer.expense_saved'));
    }

    private function ownQuote(Booking $booking, Quote $quote): void
    {
        abort_unless($quote->booking_id === $booking->id, 404);
    }

    /** @return \Illuminate\Database\Eloquent\Collection<int, Party> */
    private function parties()
    {
        return Party::orderBy('name')->get(['id', 'name', 'phone']);
    }

    /** @return \Illuminate\Database\Eloquent\Collection<int, Package> */
    private function packages()
    {
        return Package::where('active', true)->orderBy('name')->get();
    }

    /** @return array<string,mixed> */
    private function validated(Request $request, ?Booking $current = null): array
    {
        $tenantId = app(TenantContext::class)->id();

        $data = $request->validate([
            'party_id' => ['required', 'integer', Rule::exists('parties', 'id')->where('tenant_id', $tenantId)],
            'package_id' => ['nullable', 'integer', Rule::exists('photo_packages', 'id')->where('tenant_id', $tenantId)],
            'event_kind' => ['required', Rule::in(Booking::KINDS)],
            'event_on' => ['required', 'date'],
            'time_from' => ['nullable', 'date_format:H:i', 'before_or_equal:time_to'],
            'time_to' => ['nullable', 'date_format:H:i', 'after_or_equal:time_from'],
            'venue' => ['nullable', 'string', 'max:255'],
        ]);

        if (($data['time_from'] ?? null) && ! ($data['time_to'] ?? null)) {
            $data['time_to'] = $data['time_from'];
        }
        if (($data['time_to'] ?? null) && ! ($data['time_from'] ?? null)) {
            $data['time_from'] = $data['time_to'];
        }

        return [
            'party_id' => $data['party_id'],
            'package_id' => $data['package_id'] ?? null,
            'event_kind' => $data['event_kind'],
            'event_on' => $data['event_on'],
            'time_from' => $data['time_from'] ?? null,
            'time_to' => $data['time_to'] ?? null,
            'venue' => $data['venue'] ?? null,
        ];
    }
}
