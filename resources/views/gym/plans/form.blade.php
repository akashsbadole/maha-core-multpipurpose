@extends('layouts.app')
@section('title', $plan ? __('gym.edit_plan') : __('gym.add_plan'))
@section('content')
<h1>{{ $plan ? __('gym.edit_plan') : __('gym.add_plan') }}</h1>
<form class="card" method="post" action="{{ $plan ? route('gym.plans.update', $plan) : route('gym.plans.store') }}">
@csrf @if ($plan) @method('PUT') @endif
<div class="row">
<div><label for="name">{{ __('gym.plan_name') }}</label><input id="name" name="name" required maxlength="80" value="{{ old('name', $plan?->name) }}"></div>
<div><label for="duration_months">{{ __('gym.duration_months') }}</label><input id="duration_months" type="number" min="1" name="duration_months" required value="{{ old('duration_months', $plan?->duration_months ?? 1) }}"></div>
<div><label for="price">{{ __('gym.price') }}</label><input id="price" type="number" step="0.01" min="0" name="price" required value="{{ old('price', $plan ? \App\Support\Money::rupees($plan->price_paise) : '') }}"></div>
<div><label for="joining_fee">{{ __('gym.joining_fee') }}</label><input id="joining_fee" type="number" step="0.01" min="0" name="joining_fee" value="{{ old('joining_fee', $plan ? \App\Support\Money::rupees($plan->joining_fee_paise) : '') }}"></div>
<div><label for="gst_rate">{{ __('photographer.gst_rate') }}</label><select id="gst_rate" name="gst_rate">@foreach (\App\Support\InvoiceCalculator::ALLOWED_GST as $g)<option value="{{ $g }}" @selected((string) old('gst_rate', $plan?->gst_rate ?? '0') === (string)$g)>{{ $g }}</option>@endforeach</select></div>
</div>
<label><input type="checkbox" name="active" value="1" @checked(old('active', $plan?->active ?? true))> {{ __('gym.active') }}</label>
<div class="actions"><button class="btn">{{ __('messages.save') }}</button><a class="btn secondary" href="{{ route('gym.plans.index') }}">{{ __('messages.cancel') }}</a></div>
</form>
@endsection
