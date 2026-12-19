<?php

namespace App\Tailor\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Models\Party;
use App\Models\Payment;
use App\Tailor\Models\Order;
use App\Tailor\Models\OrderItem;
use App\Tailor\Models\Setting;
use App\Tailor\Models\Worker;
use App\Tailor\Services\OrderService;
use App\Tailor\Support\Capacity;
use App\Tailor\Support\GarmentFields;
use App\Tenancy\TenantContext;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use InvalidArgumentException;

class OrderController extends Controller
{
    public function __construct(private readonly OrderService $orders)
    {
    }

    public function index(): View
    {
        $capacity = Setting::singleton()->daily_capacity;
        $dueCounts = Order::notDelivered()->selectRaw('delivery_on, count(*) as c')
            ->groupBy('delivery_on')->pluck('c', 'delivery_on');

        return view('tailor.orders.index', [
            'orders' => Order::with(['party', 'worker'])->orderBy('delivery_on')->orderBy('id')->paginate(50),
            'dueThisWeek' => $this->orders->dueThisWeek(),
            'overdue' => $this->orders->overdue(),
            'overloadedDays' => $dueCounts->filter(fn ($c) => Capacity::isOverloaded((int) $c, $capacity)),
            'capacity' => $capacity,
        ]);
    }

    public function create(Request $request): View
    {
        $original = null;
        $originalId = (int) $request->query('original_order_id', 0);
        if ($originalId > 0) {
            $original = Order::with(['party', 'items'])->find($originalId);
        }

        return view('tailor.orders.form', [
            'order' => null,
            'original' => $original,
            'parties' => Party::orderBy('name')->get(['id', 'name', 'phone']),
            'workers' => Worker::orderBy('name')->get(),
            'types' => GarmentFields::TYPES,
            'fabrics' => \App\Tailor\Models\Fabric::orderBy('name')->get(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'party_id' => ['required', 'integer', Rule::exists('parties', 'id')->where('tenant_id', app(TenantContext::class)->id())],
            'garment_type' => ['required', Rule::in(GarmentFields::TYPES)],
            'fabric_source' => ['required', Rule::in(Order::FABRIC_SOURCES)],
            'delivery_on' => ['required', 'date'],
            'trial_on' => ['nullable', 'date'],
            'order_type' => ['nullable', Rule::in(Order::ORDER_TYPES)],
            'deposit' => ['nullable', 'numeric', 'min:0'],
            'rush_pct' => ['nullable', 'numeric', 'min:0', 'max:100'],
            'gst_rate' => ['nullable', Rule::in(\App\Support\InvoiceCalculator::ALLOWED_GST)],
            'worker_id' => ['nullable', 'integer', Rule::exists('tailor_workers', 'id')->where('tenant_id', app(TenantContext::class)->id())],
            'original_order_id' => ['nullable', 'integer', Rule::exists('tailor_orders', 'id')->where('tenant_id', app(TenantContext::class)->id())],
            'items' => ['required', 'array', 'min:1'],
            'items.*.description' => ['nullable', 'string', 'max:255'],
            'items.*.charge' => ['nullable', 'numeric', 'min:0'],
            'items.*.worker_id' => ['nullable', 'integer'],
            'items.*.piece_rate' => ['nullable', 'numeric', 'min:0'],
            'items.*.fabric_id' => ['nullable', 'integer'],
            'items.*.fabric_meters' => ['nullable', 'numeric', 'min:0'],
        ]);

        $items = array_values(array_filter($data['items'], fn ($i) => trim((string) ($i['description'] ?? '')) !== '' || (float) ($i['charge'] ?? 0) > 0));
        if ($items === []) {
            return back()->withInput()->with('error', __('tailor.items_required'));
        }

        $order = $this->orders->create([
            'party_id' => $data['party_id'],
            'garment_type' => $data['garment_type'],
            'fabric_source' => $data['fabric_source'],
            'delivery_on' => $data['delivery_on'],
            'trial_on' => $data['trial_on'] ?? null,
            'order_type' => $data['order_type'] ?? 'standard',
            'deposit' => $data['deposit'] ?? 0,
            'rush_pct' => $data['rush_pct'] ?? 0,
            'gst_rate' => $data['gst_rate'] ?? '0',
            'worker_id' => $data['worker_id'] ?? null,
            'original_order_id' => $data['original_order_id'] ?? null,
            'items' => $items,
        ]);

        return redirect()->route('tailor.orders.show', $order)->with('status', __('messages.saved'));
    }

    public function show(Order $order): View
    {
        $order->load(['party', 'worker', 'items.worker', 'items.fabric', 'invoice', 'profile', 'originalOrder']);

        return view('tailor.orders.show', [
            'order' => $order,
            'workers' => Worker::orderBy('name')->get(),
            'readyLink' => $order->status === 'ready' ? $this->orders->readyWhatsAppLink($order) : null,
            'readyOrders' => Order::where('status', 'ready')->with('party')->get(),
        ]);
    }

    public function advance(Request $request, Order $order): RedirectResponse
    {
        $data = $request->validate([
            'amount' => ['required', 'numeric', 'min:0.01'],
            'method' => ['required', Rule::in(Payment::METHODS)],
            'paid_on' => ['nullable', 'date'],
        ]);

        try {
            $this->orders->recordAdvance($order, $data['amount'], $data['method'], $data['paid_on'] ?? null);
        } catch (InvalidArgumentException $e) {
            return back()->with('error', $e->getMessage());
        }

        return back()->with('status', __('tailor.advance_recorded'));
    }

    public function status(Request $request, Order $order): RedirectResponse
    {
        $data = $request->validate(['status' => ['required', Rule::in(Order::STATUSES)]]);

        try {
            $this->orders->setStatus($order, $data['status']);
        } catch (InvalidArgumentException $e) {
            return back()->with('error', $e->getMessage());
        }

        return back()->with('status', __('messages.saved'));
    }

    public function completeItem(Order $order, OrderItem $item): RedirectResponse
    {
        abort_unless($item->order_id === $order->id, 404);
        $this->orders->completeItem($item);

        return back()->with('status', __('tailor.item_done'));
    }

    public function deliver(Request $request, Order $order): RedirectResponse
    {
        $data = $request->validate([
            'cash' => ['nullable', 'numeric', 'min:0'],
            'method' => ['nullable', Rule::in(Payment::METHODS)],
            'paid_on' => ['nullable', 'date'],
        ]);

        $this->orders->deliver($order, $data['cash'] ?? 0, $data['method'] ?? 'cash', $data['paid_on'] ?? null);

        return back()->with('status', __('tailor.delivered'));
    }

    public function destroy(Order $order): RedirectResponse
    {
        if ($order->items()->exists() || $order->invoice_id) {
            return back()->with('error', __('tailor.order_delete_blocked'));
        }

        $order->delete();

        return redirect()->route('tailor.orders.index')->with('status', __('messages.saved'));
    }
}
