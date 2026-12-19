@extends('layouts.app')
@section('title', __('tailor.add_order'))
@section('content')
<h1>{{ $original ? __('tailor.new_alteration') : __('tailor.add_order') }}</h1>
<form class="card" method="post" action="{{ route('tailor.orders.store') }}">
@csrf
@if ($original)<input type="hidden" name="original_order_id" value="{{ $original->id }}"><p class="muted">{{ __('tailor.alteration_from') }} #{{ $original->id }} — {{ $original->party?->name }}</p>@endif
<div class="row">
<div><label for="party_id">{{ __('tailor.customer') }}</label><select id="party_id" name="party_id" required>
@foreach ($parties as $p)<option value="{{ $p->id }}" @selected((int) old('party_id', $original?->party_id) === $p->id)>{{ $p->name }}{{ $p->phone ? ' (+'.$p->phone.')' : '' }}</option>@endforeach
</select></div>
<div><label for="garment_type">{{ __('tailor.garment') }}</label><select id="garment_type" name="garment_type" required>
@foreach ($types as $t)<option value="{{ $t }}" @selected(old('garment_type', $original?->garment_type ?? 'blouse') === $t)>{{ __('tailor.garment_'.$t) }}</option>@endforeach
</select></div>
<div><label for="fabric_source">{{ __('tailor.fabric_source') }}</label><select id="fabric_source" name="fabric_source">
@foreach (\App\Tailor\Models\Order::FABRIC_SOURCES as $s)<option value="{{ $s }}" @selected(old('fabric_source', $original?->fabric_source ?? 'customer') === $s)>{{ __('tailor.fabric_'.$s) }}</option>@endforeach
</select></div>
<div><label for="delivery_on">{{ __('tailor.delivery_on') }}</label><input id="delivery_on" type="date" name="delivery_on" required value="{{ old('delivery_on') }}"></div>
<div><label for="rush_pct">{{ __('tailor.rush_pct') }}</label><input id="rush_pct" type="number" step="0.01" min="0" max="100" name="rush_pct" value="{{ old('rush_pct', 0) }}"></div>
<div><label for="gst_rate">{{ __('messages.gst_percent') }}</label><select id="gst_rate" name="gst_rate">@foreach (\App\Support\InvoiceCalculator::ALLOWED_GST as $g)<option value="{{ $g }}" @selected(old('gst_rate', '0') === $g)>{{ $g }}%</option>@endforeach</select></div>
<div><label for="trial_on">{{ __('tailor.trial_on') }}</label><input id="trial_on" type="date" name="trial_on" value="{{ old('trial_on') }}"></div>
<div><label for="order_type">{{ __('tailor.order_type') }}</label><select id="order_type" name="order_type">@foreach (\App\Tailor\Models\Order::ORDER_TYPES as $ot)<option value="{{ $ot }}" @selected(old('order_type', $original?->order_type ?? 'standard') === $ot)>{{ __('tailor.otype_'.$ot) }}</option>@endforeach</select></div>
<div><label for="deposit">{{ __('tailor.deposit') }}</label><input id="deposit" type="number" step="0.01" min="0" name="deposit" value="{{ old('deposit') }}"></div>
<div><label for="worker_id">{{ __('tailor.worker') }}</label><select id="worker_id" name="worker_id"><option value="">—</option>
@foreach ($workers as $w)<option value="{{ $w->id }}" @selected((int) old('worker_id', $original?->worker_id) === $w->id)>{{ $w->name }}</option>@endforeach
</select></div>
</div>

<h2>{{ __('tailor.items') }}</h2>
@for ($i = 0; $i < 2; $i++)
<div class="row">
<div><label>{{ __('tailor.item_desc') }}<input name="items[{{ $i }}][description]" value="{{ $original?->items[$i]->description ?? '' }}"></label></div>
<div><label>{{ __('tailor.item_charge') }}<input type="number" step="0.01" min="0" name="items[{{ $i }}][charge]" value="{{ isset($original?->items[$i]) ? \App\Support\Money::rupees($original->items[$i]->charge_paise) : '' }}"></label></div>
<div><label>{{ __('tailor.item_worker') }}<select name="items[{{ $i }}][worker_id]"><option value="">—</option>@foreach ($workers as $w)<option value="{{ $w->id }}">{{ $w->name }}</option>@endforeach</select></label></div>
<div><label>{{ __('tailor.item_piece_rate') }}<input type="number" step="0.01" min="0" name="items[{{ $i }}][piece_rate]"></label></div>
<div><label>{{ __('tailor.fabric') }}<select name="items[{{ $i }}][fabric_id]"><option value="">—</option>@foreach ($fabrics as $f)<option value="{{ $f->id }}">{{ $f->name }} ({{ $f->qty_meters }}m)</option>@endforeach</select></label></div>
<div><label>{{ __('tailor.fabric_meters') }}<input type="number" step="0.001" min="0" name="items[{{ $i }}][fabric_meters]"></label></div>
</div>
@endfor
<div class="actions"><button class="btn">{{ __('messages.save') }}</button><a class="btn secondary" href="{{ route('tailor.orders.index') }}">{{ __('messages.cancel') }}</a></div>
</form>
@endsection
