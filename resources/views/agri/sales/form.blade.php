@extends('layouts.app')
@section('title', __('agri.new_sale'))
@section('content')
<h1>{{ __('agri.new_sale') }}</h1>
<form class="card" method="post" action="{{ route('agri.sales.store') }}">
@csrf
<div class="row">
<div><label for="party_id">{{ __('agri.farmer') }}</label><select id="party_id" name="party_id" required>@foreach ($parties as $p)<option value="{{ $p->id }}">{{ $p->name }}</option>@endforeach</select></div>
<div><label for="season_id">{{ __('agri.season') }}</label><select id="season_id" name="season_id"><option value="">—</option>@foreach ($seasons as $s)<option value="{{ $s->id }}">{{ $s->label() }}</option>@endforeach</select></div>
<div><label for="expected_recovery_on">{{ __('agri.expected_recovery_on') }}</label><input id="expected_recovery_on" type="date" name="expected_recovery_on"></div>
<div><label for="discount_pct">{{ __('agri.discount_pct') }}</label><input id="discount_pct" type="number" step="0.01" min="0" max="100" name="discount_pct" value="0"></div>
<div><label for="discount_until_on">{{ __('agri.discount_until_on') }}</label><input id="discount_until_on" type="date" name="discount_until_on"></div>
</div>
@for ($i = 0; $i < 3; $i++)
<div class="row">
<div><label>{{ __('agri.product_name') }}<select name="product_ids[]">@foreach ($products as $p)<option value="{{ $p->id }}">{{ $p->name }} ({{ $p->batch_no }}) — @inr((int)$p->rate_paise)</option>@endforeach</select></label></div>
<div><label>{{ __('agri.qty') }}<input type="number" step="0.001" min="0" name="qtys[]"></label></div>
</div>
@endfor
<div class="actions"><button class="btn">{{ __('messages.save') }}</button><a class="btn secondary" href="{{ route('agri.sales.index') }}">{{ __('messages.cancel') }}</a></div>
</form>
@endsection
