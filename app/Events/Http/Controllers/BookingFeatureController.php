<?php

namespace App\Events\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Models\Party;
use App\Models\Payment;
use App\Events\Models\Booking;
use App\Events\Models\ChecklistItem;
use App\Events\Models\Package;
use App\Events\Models\QuoteLine;
use App\Events\Services\EventsFeatureService;
use App\Tenancy\TenantContext;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use InvalidArgumentException;

class BookingFeatureController extends Controller
{
    public function __construct(private readonly EventsFeatureService $service)
    {
    }

    public function packageQuote(Request $request, Booking $booking): RedirectResponse
    {
        $data = $request->validate([
            'package_id' => ['required', 'integer', Rule::exists('events_packages', 'id')->where('tenant_id', app(TenantContext::class)->id())],
            'guests' => ['required', 'integer', 'min:1'],
        ]);

        try {
            $this->service->quoteFromPackage($booking, Package::findOrFail($data['package_id']), (int) $data['guests']);
        } catch (InvalidArgumentException $e) {
            return back()->with('error', $e->getMessage());
        }

        return back()->with('status', __('events.package_quoted'));
    }

    public function changePlates(Request $request, Booking $booking, QuoteLine $line): RedirectResponse
    {
        abort_unless($line->quote?->booking_id === $booking->id, 404);
        $data = $request->validate(['guests' => ['required', 'integer', 'min:1']]);

        try {
            $this->service->changePlates($line, (int) $data['guests']);
        } catch (InvalidArgumentException $e) {
            return back()->with('error', $e->getMessage());
        }

        return back()->with('status', __('messages.saved'));
    }

    public function vendorPayment(Request $request, Booking $booking): RedirectResponse
    {
        $data = $request->validate([
            'vendor_party_id' => ['required', 'integer', Rule::exists('parties', 'id')->where('tenant_id', app(TenantContext::class)->id())],
            'label' => ['required', 'string', 'max:255'],
            'amount' => ['required', 'numeric', 'min:0.01'],
            'paid_on' => ['required', 'date'],
            'method' => ['required', Rule::in(Payment::METHODS)],
        ]);

        $this->service->recordVendorPayment(
            $booking, Party::findOrFail($data['vendor_party_id']), $data['label'],
            $data['amount'], $data['paid_on'], $data['method'],
        );

        return back()->with('status', __('messages.saved'));
    }

    public function checklist(Request $request, Booking $booking): RedirectResponse
    {
        $data = $request->validate(['label' => ['required', 'string', 'max:255']]);
        $this->service->addChecklistItem($booking, $data['label']);

        return back()->with('status', __('messages.saved'));
    }

    public function seedChecklist(Booking $booking): RedirectResponse
    {
        $this->service->seedDefaultChecklist($booking);

        return back()->with('status', __('messages.saved'));
    }

    public function toggleChecklist(Booking $booking, ChecklistItem $item): RedirectResponse
    {
        abort_unless($item->booking_id === $booking->id, 404);
        $this->service->toggleChecklistItem($item);

        return back()->with('status', __('messages.saved'));
    }
}
