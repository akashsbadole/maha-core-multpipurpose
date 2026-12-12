<?php

namespace App\Pharmacy\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Pharmacy\Models\Refill;
use App\Tenancy\TenantContext;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class RefillController extends Controller
{
    public function index(): View
    {
        $upcoming = today()->addDays(3)->toDateString();

        $refills = Refill::with(['party', 'product'])
            ->whereIn('status', ['pending', 'reminded'])
            ->whereDate('due_on', '<=', $upcoming)
            ->orderBy('due_on')
            ->get();

        return view('pharmacy.refills.index', ['refills' => $refills]);
    }

    /** Logs the reminder and opens WhatsApp with the Marathi message pre-filled. */
    public function remind(Refill $refill, TenantContext $tenants): RedirectResponse
    {
        $refill->loadMissing(['party', 'product']);

        if (! $refill->party->phone) {
            return back()->with('error', __('messages.no_phone_or_due'));
        }

        $message = __('pharmacy.refill_text', [
            'name' => $refill->party->name,
            'business' => $tenants->get()->name,
            'product' => $refill->product->name,
        ], 'mr');

        $refill->update(['status' => 'reminded', 'reminded_at' => now()]);

        return redirect()->away('https://wa.me/' . $refill->party->phone . '?text=' . rawurlencode($message));
    }

    public function done(Refill $refill): RedirectResponse
    {
        $refill->update(['status' => 'done']);

        return back();
    }
}
