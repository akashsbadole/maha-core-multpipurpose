<?php

namespace App\Events\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Models\Party;
use App\Models\Payment;
use App\Services\InvoiceCalculator;
use App\Services\Pdf\PdfRenderer;
use App\Tenancy\TenantContext;
use App\Events\Models\AuspiciousDate;
use App\Events\Models\Booking;
use App\Events\Models\Quote;
use App\Events\Models\Resource;
use App\Events\Services\BookingPdf;
use App\Events\Services\BookingService;
use App\Events\Services\QuoteService;
use App\Events\Services\ScheduleService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use InvalidArgumentException;

class BookingController extends Controller
{
    public function __construct(
        private readonly BookingService $bookings,
        private readonly QuoteService $quotes,
        private readonly ScheduleService $schedules,
    ) {
    }

    public function index(): View
    {
        return view('events.bookings.index', [
            'bookings' => Booking::with(['party', 'resource'])->orderBy('date_from')->orderBy('id')->paginate(50),
            'auspicious' => AuspiciousDate::orderBy('on_date')->get()->keyBy(fn ($d) => $d->on_date->toDateString()),
        ]);
    }

    public function calendar(): View
    {
        $from = today();
        $to = today()->addDays(30);

        return view('events.bookings.calendar', [
            'bookings' => Booking::with(['party', 'resource'])
                ->whereDate('date_from', '<=', $to)
                ->whereDate('date_to', '>=', $from)
                ->orderBy('date_from')->get(),
            'auspicious' => AuspiciousDate::whereBetween('on_date', [$from->toDateString(), $to->toDateString()])
                ->orderBy('on_date')->get()->keyBy(fn ($d) => $d->on_date->toDateString()),
        ]);
    }

    public function create(): View
    {
        return view('events.bookings.form', [
            'booking' => null,
            'parties' => Party::orderBy('name')->get(['id', 'name', 'phone']),
            'resources' => Resource::active()->orderBy('name')->get(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        try {
            $booking = $this->bookings->create($this->validated($request));
        } catch (InvalidArgumentException $e) {
            return back()->withInput()->with('error', $e->getMessage());
        }

        return redirect()->route('events.bookings.show', $booking)->with('status', __('messages.saved'));
    }

    public function show(Booking $booking): View
    {
        $booking->load(['party', 'resource', 'invoice', 'quote.lines', 'quotes.lines', 'schedules.invoice', 'vendorPayments.vendor', 'checklistItems']);

        $balance = $booking->party ? (int) Party::withBalance()->whereKey($booking->party->id)->value('balance_paise') : 0;

        return view('events.bookings.show', [
            'booking' => $booking,
            'balance' => $balance,
            'packages' => \App\Events\Models\Package::active()->orderBy('name')->get(),
            'parties' => Party::orderBy('name')->get(['id', 'name', 'phone']),
        ]);
    }

    public function stage(Request $request, Booking $booking): RedirectResponse
    {
        $data = $request->validate([
            'stage' => ['required', Rule::in(Booking::STAGES)],
            'hold_expires_on' => ['nullable', 'date'],
        ]);

        try {
            $this->bookings->setStage($booking, $data['stage'], $data['hold_expires_on'] ?? null);
        } catch (InvalidArgumentException $e) {
            return back()->with('error', $e->getMessage());
        }

        return back()->with('status', __('messages.saved'));
    }

    public function deposit(Request $request, Booking $booking): RedirectResponse
    {
        $data = $request->validate([
            'amount' => ['required', 'numeric', 'min:0.01'],
            'method' => ['required', Rule::in(Payment::METHODS)],
            'paid_on' => ['required', 'date'],
        ]);

        try {
            $this->bookings->recordDeposit($booking, $data['amount'], $data['method'], $data['paid_on']);
        } catch (InvalidArgumentException $e) {
            return back()->with('error', $e->getMessage());
        }

        return back()->with('status', __('events.deposit_recorded'));
    }

    public function cancel(Booking $booking): RedirectResponse
    {
        $this->bookings->cancel($booking);

        return back()->with('status', __('events.cancelled_done'));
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

        try {
            $this->quotes->create($booking, $data['lines']);
        } catch (InvalidArgumentException $e) {
            return back()->with('error', $e->getMessage());
        }

        return back()->with('status', __('events.quote_created'));
    }

    public function acceptQuote(Request $request, Booking $booking, Quote $quote): RedirectResponse
    {
        abort_unless($quote->booking_id === $booking->id, 404);
        $data = $request->validate(['issue_date' => ['required', 'date']]);

        try {
            $this->quotes->accept($quote, $data['issue_date']);
        } catch (InvalidArgumentException $e) {
            return back()->with('error', $e->getMessage());
        }

        return back()->with('status', __('events.quote_accepted'));
    }

    public function storeSchedule(Request $request, Booking $booking): RedirectResponse
    {
        $data = $request->validate([
            'due_on' => ['required', 'date'],
            'amount' => ['required', 'numeric', 'min:0.01'],
            'label' => ['nullable', 'string', 'max:200'],
            'invoice_now' => ['nullable', 'boolean'],
        ]);

        $schedule = $this->schedules->add($booking, $data['due_on'], $data['amount'], $data['label'] ?? null);
        if ($request->boolean('invoice_now')) {
            $this->schedules->invoiceSchedule($schedule, $data['due_on']);
        }

        return back()->with('status', __('messages.saved'));
    }

    public function invoiceSchedule(Request $request, Booking $booking, \App\Events\Models\Schedule $schedule): RedirectResponse
    {
        abort_unless($schedule->booking_id === $booking->id, 404);
        $data = $request->validate(['issue_date' => ['required', 'date']]);
        $this->schedules->invoiceSchedule($schedule, $data['issue_date']);

        return back()->with('status', __('messages.saved'));
    }

    public function pdf(Booking $booking, BookingPdf $pdf, TenantContext $tenants): Response
    {
        abort_unless(PdfRenderer::available(), 503, __('messages.pdf_unavailable'));

        return response($pdf->render($booking, $tenants->get(), app()->getLocale()), 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'inline; filename="booking-' . $booking->id . '.pdf"',
        ]);
    }

    private function validated(Request $request): array
    {
        $tid = app(TenantContext::class)->id();

        return $request->validate([
            'party_id' => ['required', 'integer', Rule::exists('parties', 'id')->where('tenant_id', $tid)],
            'resource_id' => ['required', 'integer', Rule::exists('events_resources', 'id')->where('tenant_id', $tid)],
            'title' => ['required', 'string', 'max:200'],
            'event_kind' => ['nullable', 'string', 'max:60'],
            'date_from' => ['required', 'date'],
            'date_to' => ['nullable', 'date', 'after_or_equal:date_from'],
            'slot' => ['required', Rule::in(Booking::SLOTS)],
            'stage' => ['nullable', Rule::in(Booking::STAGES)],
            'hold_expires_on' => ['nullable', 'date'],
            'deposit' => ['nullable', 'numeric', 'min:0'],
            'retained_pct' => ['nullable', 'numeric', 'min:0', 'max:100'],
        ]) + ['date_to' => $request->input('date_to') ?: $request->input('date_from')];
    }
}
