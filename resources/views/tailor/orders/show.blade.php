@extends('layouts.app')
@section('title', __('tailor.orders_title').' #'.$order->id)
@section('content')
<h1>#{{ $order->id }} — {{ __('tailor.garment_'.$order->garment_type) }}</h1>
<p class="muted">{{ $order->party?->name }} · {{ __('tailor.fabric_'.$order->fabric_source) }} · {{ __('tailor.delivery_on') }} {{ $order->delivery_on?->format('d/m/Y') }} · {{ __('tailor.status_'.$order->status) }} · {{ __('tailor.otype_'.$order->order_type) }}
@if ($order->trial_on) · {{ __('tailor.trial_on') }} {{ $order->trial_on->format('d/m/Y') }} @endif
@if ($order->deposit_paise) · {{ __('tailor.deposit') }} @inr((int)$order->deposit_paise) @endif
@if ($order->originalOrder) · {{ __('tailor.alteration_from') }} <a href="{{ route('tailor.orders.show', $order->originalOrder) }}">#{{ $order->originalOrder->id }}</a> @endif</p>

@if ($readyLink)<p><a class="btn wa" href="{{ $readyLink }}" target="_blank" rel="noopener">{{ __('messages.send_reminder') }}</a></p>@endif
<p><a class="btn secondary" href="{{ route('tailor.orders.create', ['original_order_id' => $order->id]) }}">{{ __('tailor.new_alteration') }}</a></p>

@if ($order->profile)
<div class="card"><h2>{{ __('tailor.profiles_title') }}</h2>
<p>@foreach (($order->profile->fields ?? []) as $k => $v) {{ __('tailor.field_'.$k) }}: {{ $v }} · @endforeach</p>
@if ($order->profile->design_notes)<p>{{ $order->profile->design_notes }}</p>@endif
@if ($order->invoice)<p>{{ __('tailor.invoice') }}: <a href="{{ route('invoices.show', $order->invoice) }}">{{ $order->invoice->number }}</a> · {{ __('photographer.due') }} <span class="bad">@inr($order->invoice->duePaise())</span></p>@endif
</div>
@endif

<div class="card">
<h2>{{ __('tailor.items') }}</h2>
@foreach ($order->items as $item)
<div style="display:flex;gap:.5rem;align-items:center;flex-wrap:wrap;border-bottom:1px solid var(--line);padding:.4rem 0">
<span>{{ $item->description }} — @inr((int)$item->charge_paise) · {{ $item->worker?->name ?? '—' }} @if ($item->completed_on) · {{ __('tailor.done_on') }} {{ $item->completed_on->format('d/m/Y') }} @endif</span>
@if (!$item->completed_on)<form method="post" action="{{ route('tailor.orders.items.complete', [$order, $item]) }}">@csrf<button class="btn secondary">{{ __('tailor.complete_item') }}</button></form>@endif
</div>
@endforeach

<form method="post" action="{{ route('tailor.orders.status', $order) }}" style="margin-top:.8rem">
@csrf
<label for="status">{{ __('tailor.status') }}</label>
<select id="status" name="status">@foreach (\App\Tailor\Models\Order::STATUSES as $s)<option value="{{ $s }}" @selected($order->status === $s)>{{ __('tailor.status_'.$s) }}</option>@endforeach</select>
<button class="btn secondary">{{ __('messages.save') }}</button>
</form>
</div>

<div class="card">
<h2>{{ __('tailor.advance') }}</h2>
<form method="post" action="{{ route('tailor.orders.advance', $order) }}">
@csrf
<div class="row">
<div><label for="amount">{{ __('tailor.amount') }}</label><input id="amount" type="number" step="0.01" min="0.01" name="amount" required></div>
<div><label for="method">{{ __('tailor.method') }}</label><select id="method" name="method">@foreach (\App\Models\Payment::METHODS as $m)<option value="{{ $m }}">{{ __('messages.method_'.$m) }}</option>@endforeach</select></div>
<div><label for="paid_on">{{ __('messages.date') }}</label><input id="paid_on" type="date" name="paid_on" value="{{ today()->toDateString() }}"></div>
</div>
<div class="actions"><button class="btn secondary">{{ __('tailor.advance') }}</button></div>
</form>
</div>

@if ($order->status !== 'delivered')
<div class="card">
<h2>{{ __('tailor.deliver') }}</h2>
<form method="post" action="{{ route('tailor.orders.deliver', $order) }}">
@csrf
<div class="row">
<div><label for="cash">{{ __('tailor.cash_at_delivery') }}</label><input id="cash" type="number" step="0.01" min="0" name="cash"></div>
<div><label for="dmethod">{{ __('tailor.method') }}</label><select id="dmethod" name="method">@foreach (\App\Models\Payment::METHODS as $m)<option value="{{ $m }}">{{ __('messages.method_'.$m) }}</option>@endforeach</select></div>
<div><label for="dpaid_on">{{ __('messages.date') }}</label><input id="dpaid_on" type="date" name="paid_on" value="{{ today()->toDateString() }}"></div>
</div>
<div class="actions"><button class="btn">{{ __('tailor.deliver') }}</button></div>
</form>
</div>
@endif
@endsection
