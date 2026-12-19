@extends('layouts.app')
@section('title', __('transport.add_lr'))
@section('content')
<h1>{{ __('transport.add_lr') }}</h1>
<form class="card" method="post" action="{{ route('transport.lrs.store') }}">
@csrf
<div class="row">
<div><label for="lr_date">{{ __('transport.lr_date') }}</label><input id="lr_date" type="date" name="lr_date" required value="{{ old('lr_date', today()->toDateString()) }}"></div>
<div><label for="eway_bill_no">{{ __('transport.eway_bill_no') }}</label><input id="eway_bill_no" name="eway_bill_no" maxlength="50" value="{{ old('eway_bill_no') }}"></div>
<div><label for="trip_id">{{ __('transport.trip_optional') }}</label><select id="trip_id" name="trip_id"><option value="">—</option>@foreach ($trips as $t)<option value="{{ $t->id }}" @selected((int) old('trip_id', $tripId) === $t->id)>{{ $t->vehicle?->registration }} · {{ $t->started_on?->format('d/m/Y') }}</option>@endforeach</select></div>
<div><label for="consignor_party_id">{{ __('transport.consignor') }}</label><select id="consignor_party_id" name="consignor_party_id" required>@foreach ($parties as $p)<option value="{{ $p->id }}" @selected((int) old('consignor_party_id') === $p->id)>{{ $p->name }}</option>@endforeach</select></div>
</div>
<div class="row">
<div><label for="consignee_name">{{ __('transport.consignee') }}</label><input id="consignee_name" name="consignee_name" required maxlength="150" value="{{ old('consignee_name') }}"></div>
<div><label for="consignee_party_id">{{ __('transport.consignee_party') }}</label><select id="consignee_party_id" name="consignee_party_id"><option value="">—</option>@foreach ($parties as $p)<option value="{{ $p->id }}" @selected((int) old('consignee_party_id') === $p->id)>{{ $p->name }}</option>@endforeach</select></div>
<div><label for="goods_desc">{{ __('transport.goods_desc') }}</label><input id="goods_desc" name="goods_desc" required maxlength="255" value="{{ old('goods_desc') }}"></div>
</div>
<div class="row">
<div><label for="from_place">{{ __('transport.from_place') }}</label><input id="from_place" name="from_place" required maxlength="100" value="{{ old('from_place') }}"></div>
<div><label for="to_place">{{ __('transport.to_place') }}</label><input id="to_place" name="to_place" required maxlength="100" value="{{ old('to_place') }}"></div>
<div><label for="packages">{{ __('transport.packages') }}</label><input id="packages" type="number" min="0" name="packages" required value="{{ old('packages', 0) }}"></div>
<div><label for="weight_kg">{{ __('transport.weight_kg') }}</label><input id="weight_kg" type="number" step="0.001" min="0" name="weight_kg" required value="{{ old('weight_kg', 0) }}"></div>
</div>
<div class="row">
<div><label for="freight_type">{{ __('transport.freight_type') }}</label><select id="freight_type" name="freight_type">@foreach (\App\Transport\Models\Lr::FREIGHT_TYPES as $ft)<option value="{{ $ft }}" @selected(old('freight_type') === $ft)>{{ __('transport.freight_'.$ft) }}</option>@endforeach</select></div>
<div><label for="gst_rate">{{ __('messages.gst_percent') }}</label><select id="gst_rate" name="gst_rate">@foreach (\App\Support\InvoiceCalculator::ALLOWED_GST as $g)<option value="{{ $g }}">{{ $g }}%</option>@endforeach</select></div>
<div><label for="freight_rupees">{{ __('transport.freight_amount') }}</label><input id="freight_rupees" type="number" step="0.01" min="0" name="freight_rupees" required value="{{ old('freight_rupees') }}"></div>
<div><label for="loading_rupees">{{ __('transport.loading_amount') }}</label><input id="loading_rupees" type="number" step="0.01" min="0" name="loading_rupees" value="{{ old('loading_rupees') }}"></div>
<div><label for="detention_rupees">{{ __('transport.detention_amount') }}</label><input id="detention_rupees" type="number" step="0.01" min="0" name="detention_rupees" value="{{ old('detention_rupees') }}"></div>
</div>
<div class="row">
<div><label for="paid_now">{{ __('transport.paid_now') }}</label><input id="paid_now" type="number" step="0.01" min="0" name="paid_now" value="{{ old('paid_now') }}"></div>
<div><label for="paid_now_method">{{ __('photographer.method') }}</label><select id="paid_now_method" name="paid_now_method">@foreach (\App\Models\Payment::METHODS as $m)<option value="{{ $m }}">{{ __('messages.method_'.$m) }}</option>@endforeach</select></div>
<div><label for="paid_now_on">{{ __('messages.date') }}</label><input id="paid_now_on" type="date" name="paid_now_on" value="{{ today()->toDateString() }}"></div>
</div>
<p class="muted">{{ __('transport.paid_now_hint') }}</p>
<div class="actions"><button class="btn">{{ __('messages.save') }}</button><a class="btn secondary" href="{{ route('transport.lrs.index') }}">{{ __('messages.cancel') }}</a></div>
</form>
@endsection
