<?php

namespace App\Gym\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Models\Party;
use App\Models\Payment;
use App\Gym\Models\PtPack;
use App\Gym\Services\GymFeatureService;
use App\Tenancy\TenantContext;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use InvalidArgumentException;

class PtController extends Controller
{
    public function index(): View
    {
        return view('gym.pt.index', [
            'packs' => PtPack::with('party')->orderByDesc('id')->paginate(50),
            'parties' => Party::orderBy('name')->get(['id', 'name', 'phone']),
        ]);
    }

    public function store(Request $request, GymFeatureService $service): RedirectResponse
    {
        $data = $request->validate([
            'party_id' => ['required', 'integer', Rule::exists('parties', 'id')->where('tenant_id', app(TenantContext::class)->id())],
            'name' => ['required', 'string', 'max:150'],
            'total_sessions' => ['required', 'integer', 'min:1'],
            'price' => ['required', 'numeric', 'min:0'],
            'gst_rate' => ['nullable', Rule::in(\App\Support\InvoiceCalculator::ALLOWED_GST)],
            'collect' => ['nullable', 'numeric', 'min:0'],
            'method' => ['nullable', Rule::in(Payment::METHODS)],
            'trainer_name' => ['nullable', 'string', 'max:120'],
        ]);

        $service->sellPtPack(
            Party::findOrFail($data['party_id']), $data['name'], (int) $data['total_sessions'],
            $data['price'], $data['collect'] ?? 0, $data['method'] ?? 'cash', $data['trainer_name'] ?? null, $data['gst_rate'] ?? '0',
        );

        return back()->with('status', __('messages.saved'));
    }

    public function consume(PtPack $pack, GymFeatureService $service): RedirectResponse
    {
        try {
            $service->consumePtSession($pack);
        } catch (InvalidArgumentException $e) {
            return back()->with('error', $e->getMessage());
        }

        return back()->with('status', __('gym.pt_consumed'));
    }
}
